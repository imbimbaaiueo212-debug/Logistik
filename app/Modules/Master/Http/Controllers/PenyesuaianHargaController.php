<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Models\PenyesuaianHarga;
use App\Modules\Master\Models\PenyesuaianHargaBatch;
use App\Modules\Master\Models\PenyesuaianHargaFile;
use App\Modules\Master\Models\RumusHargaLog;
use App\Modules\Master\Models\Product;
use App\Modules\Master\Services\PenyesuaianHargaPdfParser;
use App\Modules\Master\Support\PenyesuaianHargaData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Quotation: harga beli baru dari percetakan (PDF) -> harga jual otomatis -> ACC -> publikasi.
 *
 * Alur:
 *  1. Import 3 file: surat permohonan + PDF data perubahan (Modul & Raport, Seragam/Tas/KPK).
 *     Data masuk sebagai satu batch berstatus "menunggu"; belum ada harga di Master Product yang berubah.
 *  2. Halaman menampilkan perbandingan harga 2024, harga beli aplikasi, harga 2026 (pengajuan percetakan),
 *     dan harga jual otomatis (Modul: beli x 1,49; selain Modul: beli x 1,20).
 *  3. Admin menyetujui (ACC) -> harga beli & harga jual di Master Product diperbarui (dipublikasikan),
 *     atau menolak -> tidak ada harga yang berubah.
 */
class PenyesuaianHargaController extends Controller
{
    private const PESAN_ACC = [
        'tanggal_acc.required'        => 'Tanggal ACC wajib diisi (sesuai tanggal pada dokumen ACC).',
        'tanggal_acc.date'            => 'Tanggal ACC tidak valid.',
        'tanggal_acc.before_or_equal' => 'Tanggal ACC tidak boleh lebih dari hari ini.',
        'bukti_acc.mimes'             => 'Bukti ACC harus berformat PDF, JPG, atau PNG.',
        'bukti_acc.max'               => 'Bukti ACC maksimal 10 MB.',
    ];

    /** true = admin yang meng-import boleh meng-ACC batch-nya sendiri. Ubah ke false untuk pemisahan tugas. */
    private const BOLEH_SETUJUI_SENDIRI = true;

    /** Daftar perubahan harga (per tanggal berlaku), dengan filter tahun / bulan / status. */
    public function index(Request $request)
    {
        return $this->daftar($request, false);
    }

    /** Daftar perubahan harga versi JUAL (data sama dengan Beli, tampilannya khusus harga jual). */
    public function indexJual(Request $request)
    {
        return $this->daftar($request, true);
    }

    /** Detail perubahan harga jual: harga jual lama, baru, dan persentase kenaikannya. */
    public function showJual(Request $request, int $id)
    {
        $batch = PenyesuaianHargaBatch::with(['files', 'supplier'])->findOrFail($id);
        $data  = $this->dataTampilan($request, $batch);

        // ACC Jual berdiri sendiri: tidak menunggu ACC Beli
        $bolehReviewJual = $batch->isBelumFinal() && Auth::user()->isAdmin()
            && (self::BOLEH_SETUJUI_SENDIRI || $batch->created_by !== Auth::id())
            && $this->barisPerluJual($batch)->isNotEmpty();

        return view('master::penyesuaian_harga.show_jual', $data + [
            'batch'           => $batch,
            'bolehReviewJual' => $bolehReviewJual,
            'sudahJual'       => $batch->rows()->whereNotNull('diterapkan_pada')->exists(),
            'bolehManual'     => ($batch->isMenunggu() || $batch->isMenungguJual()) && Auth::user()->isAdmin(),
            'opsiProduk'      => $batch->isBelumFinal() ? $this->opsiProdukMaster() : collect(),
            'pengaliModul' => $batch->pengaliModul(),
            'pembulatan'   => $batch->pembulatan(),
            'hargaTambahan' => $batch->hargaTambahan(),
            'pengaliLain'  => $batch->pengaliLain(),
            'opsiRole'     => Product::rekap()->whereNotNull('role')->where('role', '!=', '')->distinct()->orderBy('role')->pluck('role')
                ->merge(['jual', 'tidak_dijual', 'stock'])->unique()->values(),
        ]);
    }

    /**
     * Data rekap per produk untuk satu jenis ($jenis = beli | jual).
     * Hanya hasil yang SUDAH DISETUJUI mengubah nilai: Beli = baris yang sudah di-ACC Beli, Jual = yang sudah di-ACC Jual
     * (diterapkan ke Master Product). Penyesuaian yang belum disetujui memakai nilai sebelumnya (harga lama).
     * @return array{batches: \Illuminate\Support\Collection, baris: array}
     */
    private function dataRekap(Request $request, string $jenis): array
    {
        $batches = $this->batchRekap($jenis)->with('supplier')
            ->get()
            ->sortBy(fn ($b) => ($b->berlaku_mulai?->format('Y-m-d') ?? $b->created_at->format('Y-m-d')) . sprintf('%08d', $b->id))
            ->values();

        if ($request->filled('tahun')) {
            $batches = $batches->filter(fn ($b) => ($b->berlaku_mulai ?? $b->created_at)->format('Y') === (string) $request->tahun)->values();
        }

        $rows = $batches->isEmpty() ? collect() : PenyesuaianHarga::whereIn('batch_id', $batches->pluck('id'))->get();
        $produk = Product::whereIn('id', $rows->pluck('product_id')->filter()->unique())->get()->keyBy('id');

        // kelompokkan baris per produk (atau per nama bila belum cocok), per batch
        $kelompok = [];
        foreach ($rows as $r) {
            $kunci = $r->product_id ? 'p' . $r->product_id : 'n' . mb_strtolower(trim((string) $r->nama));
            $kelompok[$kunci][$r->batch_id] = $r;
        }

        $baris = [];
        $setujui = [];   // batch_id => jumlah baris disetujui
        foreach ($kelompok as $kunci => $perBatch) {
            $contoh = reset($perBatch);
            $p = $contoh->product_id ? ($produk[$contoh->product_id] ?? null) : null;

            // nilai awal (harga lama)
            if ($jenis === 'beli') {
                $awal = null;
                foreach ($batches as $b) {
                    if (isset($perBatch[$b->id]) && $perBatch[$b->id]->harga_2024 !== null) { $awal = (float) $perBatch[$b->id]->harga_2024; break; }
                }
            } else {
                $awal = $p ? ($p->harga_jual !== null ? (float) $p->harga_jual : null) : null;
                foreach ($batches as $b) {
                    $r = $perBatch[$b->id] ?? null;
                    if ($r && $r->diterapkan_pada !== null && $r->harga_jual_sebelum !== null) { $awal = (float) $r->harga_jual_sebelum; break; }
                }
            }

            $sel = [];
            $nilai = $awal;
            foreach ($batches as $b) {
                $r = $perBatch[$b->id] ?? null;
                if (! $r) { $sel[$b->id] = null; continue; }

                $ok = $jenis === 'beli'
                    ? $r->beliSudahMasuk()
                    : ($r->diterapkan_pada !== null);
                $baru = $jenis === 'beli' ? $r->harga_2026 : $r->harga_jual_baru;

                $lama = $nilai;
                if ($ok && $baru !== null) {
                    $nilai = (float) $baru;
                    $setujui[$b->id] = ($setujui[$b->id] ?? 0) + 1;
                }
                // usulan (belum disetujui): ditampilkan terpisah, tidak mengubah nilai rekap
                $usul = null;
                if (! ($ok && $baru !== null)) {
                    if ($jenis === 'beli') {
                        $usul = $r->harga_2026 !== null ? (float) $r->harga_2026 : null;
                    } elseif ($r->harga_2026 !== null) {
                        $usul = Product::hitungHargaJual(
                            (float) $r->harga_2026, $p->jenis ?? null, (int) ($p->isi ?? 1) ?: 1,
                            $this->kelompokBarang($r, $p) === PenyesuaianHargaData::GRUP_MODUL,
                            $b->pengaliModul(), $b->pengaliLain(), $b->pembulatan(), $b->hargaTambahan()
                        );
                    }
                }
                $sel[$b->id] = [
                    'v'    => $nilai,
                    'ok'   => $ok && $baru !== null,
                    'chg'  => ($ok && $baru !== null && $lama > 0) ? ($nilai - $lama) / $lama * 100 : null,
                    'usul' => $usul,
                    'usulChg' => ($usul !== null && $nilai > 0) ? ($usul - $nilai) / $nilai * 100 : null,
                ];
            }

            $baris[] = [
                'label' => $p->label ?? '', 'nama' => $p->name ?? $contoh->nama, 'jenis' => $p->jenis ?? $contoh->grup,
                // Beli: satuan supplier. Jual: satuan jual (Isi 1 mengikuti satuan supplier, Isi > 1 = Paket), sama dengan Rekap Produk
                'satuan' => ! $p ? null : ($jenis === 'beli'
                    ? $p->satuan
                    : (in_array(strtolower(trim((string) $p->satuan_jual)), ['', 'satuan'], true)
                        ? ((int) $p->isi > 1 ? 'Paket' : ($p->satuan ?: 'Satuan'))
                        : $p->satuan_jual)),
                'awal' => $awal, 'sel' => $sel,
                // keterangan harga awal (Beli dan Jual): tahun harga lama
                'awalTahun' => $awal > 0 ? 2024 : null,
                'now' => $p ? ($jenis === 'beli' ? $p->harga_beli : $p->harga_jual) : null,
            ];
        }

        if ($request->filled('cari')) {
            $k = mb_strtolower(trim($request->cari));
            $baris = array_filter($baris, fn ($x) => str_contains(mb_strtolower($x['label'] . ' ' . $x['nama']), $k));
        }
        usort($baris, fn ($a, $b) => [$a['jenis'], $a['nama']] <=> [$b['jenis'], $b['nama']]);

        // tahun harga baru (dari Tanggal Berlaku) dan tanggal rilisnya (tanggal ACC, sama dengan Tgl Rilis di Rekap Produk)
        $info = [];
        foreach ($batches as $b) {
            $acc = $jenis === 'beli'
                ? ($b->tanggal_acc_beli ?? $b->acc_beli_at)
                : ($b->tanggal_acc_jual ?? $b->published_at);
            $info[$b->id] = [
                'tahun' => ($b->berlaku_mulai ?? $b->created_at)->format('Y'),
                'rilis' => ($acc && ($setujui[$b->id] ?? 0) > 0) ? \Carbon\Carbon::parse($acc)->format('d/m/Y') : null,
            ];
        }

        return ['infoBatch' => $info, 'batches' => $batches, 'baris' => $baris, 'setujui' => $setujui, 'totalPerBatch' => $rows->groupBy('batch_id')->map->count()];
    }

    /** Dokumen yang masuk Rekap. Rekap Beli: yang Jual-nya ditolak tetap masuk selama ada ACC Beli. */
    private function batchRekap(string $jenis)
    {
        return PenyesuaianHargaBatch::where(function ($q) use ($jenis) {
            $q->where('status', '!=', PenyesuaianHargaBatch::DITOLAK);
            if ($jenis === 'beli') {
                $q->orWhereHas('rows', fn ($r) => $r->whereNotNull('disetujui_beli_pada'));
            }
        });
    }

    private function jenisRekap(Request $request): string
    {
        return $request->get('jenis') === 'jual' ? 'jual' : 'beli';
    }

    /** Rekap Beli / Rekap Jual per produk per periode penyesuaian. */
    public function rekap(Request $request)
    {
        $jenis = $this->jenisRekap($request);
        $d = $this->dataRekap($request, $jenis);
        $hal = max(1, (int) $request->get('page', 1));
        $per = 50;
        $total = count($d['baris']);
        $tahunList = $this->batchRekap($jenis)->get()
            ->map(fn ($b) => ($b->berlaku_mulai ?? $b->created_at)->format('Y'))->unique()->sortDesc()->values();

        return view('master::penyesuaian_harga.rekap', [
            'jenis'     => $jenis,
            'batches'   => $d['batches'],
            'infoBatch' => $d['infoBatch'],
            'setujui'   => $d['setujui'],
            'totalBatch' => $d['totalPerBatch'],
            'baris'     => array_slice($d['baris'], ($hal - 1) * $per, $per),
            'paginator' => new \Illuminate\Pagination\LengthAwarePaginator([], $total, $per, $hal, ['path' => $request->url(), 'query' => $request->query()]),
            'total'     => $total,
            'tahunList' => $tahunList,
        ]);
    }

    /** Export Excel rekap (jenis dan filter sama). */
    public function rekapExport(Request $request)
    {
        $jenis = $this->jenisRekap($request);
        $d = $this->dataRekap($request, $jenis);
        $judul = ['Label', 'Produk', 'Jenis', 'Satuan', $jenis === 'beli' ? 'Harga Beli Awal' : 'Harga Jual Awal (paket)'];
        $judul[] = 'Tahun Harga Awal';
        foreach ($d['batches'] as $b) {
            $i = $d['infoBatch'][$b->id];
           $judul[] = 'Harga Penyesuaian ' . ($b->no_ra ?: '#' . $b->id) . ' - Harga ' . $i['tahun'] . ', berlaku ' . ($b->berlaku_mulai?->format('d/m/Y') ?? '-')
                . ', rilis ' . ($i['rilis'] ?? '-') . ' (nilai; * = belum disetujui)';
        }
        $judul[] = $jenis === 'beli' ? 'Harga Beli Saat Ini' : 'Harga Jual Saat Ini (paket)';

        $rows = [];
        foreach ($d['baris'] as $x) {
            $r = [$x['label'], $x['nama'], $x['jenis'], $x['satuan'], $x['awal']];
            $r[] = $x['awalTahun'];
            foreach ($d['batches'] as $b) {
                $c = $x['sel'][$b->id] ?? null;
                $r[] = $c === null ? null : ($c['v'] === null ? null : ($c['ok'] ? $c['v'] : $c['v'] . ' *' . ($c['usul'] !== null ? ' (usulan ' . round($c['usul']) . ')' : '')));
            }
            $r[] = $x['now'];
            $rows[] = $r;
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Modules\Master\Exports\RekapPenyesuaianHargaExport($judul, $rows),
            'Rekap-' . ($jenis === 'beli' ? 'Beli' : 'Jual') . '-Penyesuaian-Harga.xlsx'
        );
    }

    /** Histori rumus harga jual + harga yang sudah diterapkan ke Master Product, bisa difilter tanggal dan produk. */
    public function historiRumus(Request $request)
    {
        $logAda = \Illuminate\Support\Facades\Schema::hasTable('rumus_harga_log');

        $log = collect();
        if ($logAda) {
            $q = RumusHargaLog::with('batch')->orderByDesc('created_at')->orderByDesc('id');
            if ($request->filled('dari'))   { $q->whereDate('created_at', '>=', $request->dari); }
            if ($request->filled('sampai')) { $q->whereDate('created_at', '<=', $request->sampai); }
            $log = $q->limit(500)->get();
        }

        $q = PenyesuaianHarga::with(['batch', 'product'])
            ->whereNotNull('diterapkan_pada')
            ->orderByDesc('diterapkan_pada')->orderByDesc('id');
        if ($request->filled('dari'))   { $q->whereDate('diterapkan_pada', '>=', $request->dari); }
        if ($request->filled('sampai')) { $q->whereDate('diterapkan_pada', '<=', $request->sampai); }
        if ($request->filled('cari')) {
            $k = '%' . trim($request->cari) . '%';
            $q->where(function ($w) use ($k) {
                $w->where('nama', 'like', $k)
                  ->orWhereHas('product', fn ($p) => $p->where('label', 'like', $k)->orWhere('name', 'like', $k));
            });
        }
        $harga = $q->paginate(50)->withQueryString();

        return view('master::penyesuaian_harga.histori_rumus', [
            'log'    => $log,
            'logAda' => $logAda,
            'harga'  => $harga,
        ]);
    }

    /** Simpan pengali harga jual (diisi manual): Modul mis. 1,49 dan selain Modul mis. 1,2. Hanya sebelum di-ACC. */
    public function simpanPengali(Request $request, int $id)
    {
        $batch = PenyesuaianHargaBatch::findOrFail($id);

        if ($batch->rows()->whereNotNull('diterapkan_pada')->exists()) {
            return back()->with('error', 'Pengali tidak bisa diubah karena sudah ada ACC Jual. Batalkan ACC Jual dulu.');
        }

        // Dokumen ditolak boleh diubah rumusnya (hanya hitungan, Master Product tidak disentuh); yang sudah dipublikasi tidak.
        if (! $batch->isBelumFinal() && $batch->status !== PenyesuaianHargaBatch::DITOLAK) {
            return back()->with('error', 'Pengali tidak bisa diubah karena import ini sudah dipublikasikan.');
        }

        // Boleh ketik koma (1,49) maupun titik (1.49).
        // Kosong atau 0 = tanpa pengali (x1): harga jual mengikuti harga beli.
        $bersih = function ($v) {
            $v = str_replace(',', '.', trim((string) $v));
            return ($v === '' || (is_numeric($v) && (float) $v == 0.0)) ? '1' : $v;
        };
        $request->merge([
            'pengali_modul' => $bersih($request->input('pengali_modul')),
            'pengali_lain'  => $bersih($request->input('pengali_lain')),
            // Pembulatan: boleh ketik 1000 / 1.000; kosong atau 0 = tanpa pembulatan
            'pembulatan'    => preg_replace('/[^0-9]/', '', (string) $request->input('pembulatan')) ?: '0',
            // Harga tambahan (Rp per satuan): boleh 500 / 1.000; kosong = 0
            'harga_tambahan' => preg_replace('/[^0-9]/', '', (string) $request->input('harga_tambahan')) ?: '0',
        ]);

        $data = $request->validate([
            'pengali_modul' => ['required', 'numeric', 'min:1', 'max:5'],
            'pengali_lain'  => ['required', 'numeric', 'min:1', 'max:5'],
            'pembulatan'    => ['required', 'integer', 'min:0', 'max:100000'],
            'harga_tambahan' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], [
            'pembulatan.integer' => 'Pembulatan harus angka bulat, mis. 100 atau 1000.',
            'pembulatan.max'     => 'Pembulatan maksimal Rp 100.000.',
            '*.numeric' => 'Pengali harus berupa angka, mis. 1,49',
            '*.min'     => 'Pengali minimal 1 (kosongkan atau isi 0 supaya harga jual sama dengan harga beli).',
            '*.max'     => 'Pengali maksimal 5.',
        ]);

        $sebelum = [
            'pengali_modul'  => $batch->pengaliModul(),
            'pengali_lain'   => $batch->pengaliLain(),
            'pembulatan'     => $batch->pembulatan(),
            'harga_tambahan' => $batch->hargaTambahan(),
        ];

        $batch->update([
            'pengali_modul' => $data['pengali_modul'],
            'pengali_lain'  => $data['pengali_lain'],
            'pembulatan'    => $data['pembulatan'],
            'harga_tambahan' => $data['harga_tambahan'],
        ]);

        RumusHargaLog::catat($batch->fresh(), 'simpan', $sebelum);

        return redirect()->route('penyesuaian-harga-jual.show', $batch->id)->with('success', 'Pengali, harga tambahan, dan pembulatan harga jual disimpan. Harga jual dihitung ulang.');
    }

    /** Unduh PDF harga jual sebelum & sesudah (filter ikut terbawa). */
    public function pdfJual(Request $request)
    {
        $batch = PenyesuaianHargaBatch::findOrFail((int) $request->get('batch'));
        $data  = $this->dataTampilan($request, $batch);

        // enable_php / isPhpEnabled: dibutuhkan untuk footer nomor halaman (skrip di pdf_jual.blade.php)
        return Pdf::loadView('master::penyesuaian_harga.pdf_jual', $data + ['batch' => $batch])
            ->setPaper('a4', 'landscape')
            ->setOptions(['enable_php' => true, 'isPhpEnabled' => true])
            ->stream($this->namaBerkasPdf($batch, 'Jual'));
    }

    private function daftar(Request $request, bool $jual)
    {
        $q = PenyesuaianHargaBatch::with('supplier')
            ->withCount(['rows', 'rows as rows_acc_count' => fn ($r) => $r->whereNotNull('disetujui_beli_pada')])
            ->orderByDesc('berlaku_mulai')->orderByDesc('id');
        $tgl = 'COALESCE(berlaku_mulai, DATE(created_at))';

        if ($request->filled('tahun')) {
            $q->whereRaw("YEAR($tgl) = ?", [(int) $request->get('tahun')]);
        }
        if ($request->filled('bulan')) {
            $q->whereRaw("MONTH($tgl) = ?", [(int) $request->get('bulan')]);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->get('status'));
        }

        $batches = $q->paginate(20)->withQueryString();

        // Nomor "perubahan ke-N" per tahun berlaku (dari semua data, bukan hanya halaman ini)
        $semua = PenyesuaianHargaBatch::get(['id', 'berlaku_mulai', 'created_at']);
        $urut = [];
        $perTahun = $semua->sortBy(fn ($b) => [($b->berlaku_mulai ?? $b->created_at)->format('Y-m-d'), $b->id])
            ->groupBy(fn ($b) => ($b->berlaku_mulai ?? $b->created_at)->format('Y'));
        foreach ($perTahun as $grup) {
            foreach ($grup->values() as $i => $b) {
                $urut[$b->id] = $i + 1;
            }
        }
        $tahunList = $semua->map(fn ($b) => (int) ($b->berlaku_mulai ?? $b->created_at)->format('Y'))->unique()->sortDesc()->values();

        return view('master::penyesuaian_harga.index', [
            'batches'   => $batches,
            'urutBatch' => $urut,
            'tahunList' => $tahunList,
            'modeJual'  => $jual,
        ]);
    }

    /** Halaman form import. */
    public function create()
    {
        return view('master::penyesuaian_harga.create', [
            'punyaMenunggu' => PenyesuaianHargaBatch::whereIn('status', [PenyesuaianHargaBatch::MENUNGGU, PenyesuaianHargaBatch::MENUNGGU_JUAL])->exists(),
            'parserSiap'    => class_exists(\Smalot\PdfParser\Parser::class),
            'suppliers'     => \App\Modules\Master\Models\Supplier::orderBy('nama_supplier')->get(['id', 'nama_supplier']),
        ]);
    }

    /** Halaman input manual: pilih produk Master lalu isi harga beli baru (tanpa file import). */
    public function manual(Request $request)
    {
        // Relasi supplier - produk (diisi dari halaman Produk Supplier): dipakai untuk menyaring daftar produk per supplier
        $perProduk = [];
        foreach (DB::table('product_supplier')->get(['supplier_id', 'product_id']) as $r) {
            $perProduk[$r->product_id][] = (int) $r->supplier_id;
        }

        $produk = Product::rekapTermasukBaru()->orderBy('name')->get(['id', 'name', 'kategori', 'jenis', 'harga_beli', 'isi'])
            ->map(fn ($p) => [
                'id'       => $p->id,
                'nama'     => $p->name,
                'kategori' => $p->kategori ?: '-',
                'jenis'    => $p->jenis ?: '-',
                'beli'     => $p->harga_beli !== null ? (float) $p->harga_beli : 0,
                'punya'    => $p->harga_beli !== null && (float) $p->harga_beli > 0,   // false = produk baru, belum pernah punya harga
                'isi'      => max(1, (int) $p->isi),
                'sup'      => $perProduk[$p->id] ?? [],
            ])->values();

        $menunggu = PenyesuaianHargaBatch::whereIn('status', [PenyesuaianHargaBatch::MENUNGGU, PenyesuaianHargaBatch::MENUNGGU_JUAL])->orderByDesc('id')->first();

        return view('master::penyesuaian_harga.manual', [
            'punyaMenunggu' => (bool) $menunggu,
            'batchMenunggu' => $menunggu,
            'suppliers'     => \App\Modules\Master\Models\Supplier::orderBy('nama_supplier')->get(['id', 'nama_supplier']),
            'produk'        => $produk,
            'supplierAwal'  => (int) $request->input('supplier', 0),   // ?supplier=ID dari halaman Produk Supplier
        ]);
    }

    /** Simpan input manual sebagai batch biasa (status menunggu ACC Beli, lalu ACC Jual seperti import). */
    public function simpanManual(Request $request)
    {
        $request->validate([
            'supplier_id'          => ['required', 'integer', 'exists:suppliers,id'],
            'berlaku_mulai'        => ['required', 'date'],
            'judul'                => ['nullable', 'string', 'max:150'],
            'nomor_surat'          => ['nullable', 'string', 'max:100'],
            'tanggal_surat'        => ['nullable', 'date'],
            'catatan'              => ['nullable', 'string', 'max:1000'],
            'lampiran'             => ['nullable', 'array', 'max:10'],
            'lampiran.*'           => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.product_id'   => ['required', 'integer', 'exists:products,id', 'distinct'],
            'items.*.harga_baru'   => ['required', 'numeric', 'min:0'],
        ], [
            'supplier_id.required'   => 'Pilih supplier untuk RA ini.',
            'berlaku_mulai.required' => 'Tanggal berlaku harga wajib diisi.',
            'items.required'         => 'Belum ada produk yang diubah harganya.',
            'items.min'              => 'Belum ada produk yang diubah harganya.',
            'items.*.product_id.distinct' => 'Ada produk yang terpilih dua kali.',
        ]);

        // Input manual boleh dibuat walau ada RA lain yang menunggu ACC; tiap RA di-ACC sendiri-sendiri.

        $items = collect($request->input('items'));
        $produk = Product::whereIn('id', $items->pluck('product_id'))->get()->keyBy('id');

        $batch = DB::transaction(function () use ($request, $items, $produk) {
            $batch = PenyesuaianHargaBatch::create([
                'no_ra'         => PenyesuaianHargaBatch::buatNoRa(),
                'supplier_id'   => (int) $request->input('supplier_id'),
                'judul'         => $request->filled('judul') ? trim($request->input('judul')) : null,
                // kosong = nomor surat otomatis (urut/KODE SUPPLIER/HB/bulan romawi/tahun)
                'nomor_surat'   => filled(trim((string) $request->input('nomor_surat')))
                    ? trim($request->input('nomor_surat'))
                    : PenyesuaianHargaBatch::buatNomorSurat((int) $request->input('supplier_id'), $request->input('tanggal_surat')),
                'tanggal_surat' => $request->input('tanggal_surat'),
                'berlaku_mulai' => $request->input('berlaku_mulai'),
                'catatan'       => $request->input('catatan'),
                'status'        => PenyesuaianHargaBatch::MENUNGGU,
                'created_by'    => Auth::id(),
            ]);

            foreach ((array) $request->file('lampiran') as $f) {
                if (! $f) {
                    continue;
                }
                $batch->files()->create([
                    'jenis'  => 'lampiran',
                    'path'   => $f->store('penyesuaian-harga', 'local'),
                    'nama'   => $f->getClientOriginalName(),
                    'ukuran' => $f->getSize(),
                ]);
            }

            $nomor = [];
            foreach ($items as $it) {
                $p = $produk[(int) $it['product_id']];
                $modul = Product::adalahModul($p->jenis) || preg_match('/modul|raport|rapor/i', (string) $p->name);
                $grup = $modul ? PenyesuaianHargaData::GRUP_MODUL : PenyesuaianHargaData::GRUP_LAINNYA;
                $nomor[$grup] = ($nomor[$grup] ?? 0) + 1;

                $batch->rows()->create([
                    'grup'       => $grup,
                    'no'         => $nomor[$grup],
                    'nama'       => $p->name,
                    'harga_2024' => (float) ($p->harga_beli ?? 0),   // harga beli sebelum diubah
                    'harga_2026' => (float) $it['harga_baru'],       // harga beli baru
                    'product_id' => $p->id,
                ]);
            }

            return $batch;
        });

        return redirect()->route('penyesuaian-harga.show', $batch->id)
            ->with('success', 'Input manual tersimpan: <b>' . $items->count() . '</b> produk. Periksa perbandingan di bawah, lalu ACC Beli dan ACC Jual agar harga berubah di Master Product.');
    }

    /** Detail satu perubahan harga: info surat, ACC, tabel perbandingan. */
    public function show(Request $request, int $id)
    {
        $batch = PenyesuaianHargaBatch::with(['files', 'creator', 'reviewer', 'supplier'])->findOrFail($id);
        $data  = $this->dataTampilan($request, $batch);

        // ACC Beli boleh bertahap: baris yang belum di-ACC tetap bisa disusulkan selama ACC Jual belum dilakukan
        $sisaBeli = $this->sisaAccBeli($batch);
        $bolehReview = $batch->isBelumFinal() && $sisaBeli > 0 && Auth::user()->isAdmin()
            && (self::BOLEH_SETUJUI_SENDIRI || $batch->created_by !== Auth::id());

        // Rekap baris "Beda dari 2024" (tampilan ?rekap=beda, unduh Excel ?export=beda). Tanpa route baru.
        $modeRekap = $request->get('rekap') === 'beda' || $request->get('export') === 'beda';
        $rekapBeda = $modeRekap ? $this->susunRekapBeda($request, $data) : null;
        if ($request->get('export') === 'beda') {
            return $this->unduhRekapBeda($batch, $rekapBeda);
        }

        return view('master::penyesuaian_harga.show', $data + [
            'modeRekap'    => $request->get('rekap') === 'beda',
            'rekapBeda'    => $rekapBeda,
            'batch'        => $batch,
            'bolehReview'  => $bolehReview,
            'sisaBeli'     => $sisaBeli,
            'sudahBeli'    => $batch->rows()->whereNotNull('disetujui_beli_pada')->count(),
            'suppliers'    => \App\Modules\Master\Models\Supplier::orderBy('nama_supplier')->get(['id', 'nama_supplier']),
            'pengaliModul' => $batch->pengaliModul(),
            'pembulatan'   => $batch->pembulatan(),
            'hargaTambahan' => $batch->hargaTambahan(),
            'pengaliLain'  => $batch->pengaliLain(),
            // dropdown "cocokkan ke produk Master" untuk baris yang produknya belum ketemu (hanya sebelum ACC Beli)
            'opsiProduk'   => $batch->isMenunggu() ? $this->opsiProdukMaster() : collect(),
        ]);
    }

    /**
     * Daftar produk yang statusnya "Beda dari 2024" (harga 2024 percetakan <> Harga Beli aplikasi),
     * mengikuti filter kelompok & cari nama yang sama dengan tabel utama, plus filter arah selisih dan urutan.
     */
    private function susunRekapBeda(Request $request, array $data): array
    {
        $arah = in_array($request->get('arah'), ['tinggi', 'rendah'], true) ? $request->get('arah') : null;
        $urut = in_array($request->get('urut'), ['no', 'selisih', 'nama'], true) ? $request->get('urut') : 'no';

        $semua = [];
        foreach ($data['rows'] as $r) {
            if (($data['status'][$r->id] ?? null) !== 'beda') {
                continue;
            }
            $p   = $data['produk'][$r->id] ?? null;
            $app = $p ? $r->hargaBeliLama($p) : null;
            $app = $app !== null ? (float) $app : null;
            $h24 = (float) $r->harga_2024;
            $h26 = (float) $r->harga_2026;

            $semua[] = [
                'no'      => $r->no,
                'grup'    => $r->grup,
                'nama'    => $r->nama,
                'master'  => $p ? $p->name : null,
                'label'   => $p ? $p->label : null,
                'h24'     => $h24,
                'app'     => $app,
                'selisih' => $app !== null ? $app - $h24 : null,
                'h26'     => $h26,
                'naik'    => $h24 > 0 ? ($h26 - $h24) / $h24 * 100 : null,
            ];
        }

        $tinggi = collect($semua)->filter(fn ($x) => $x['selisih'] !== null && $x['selisih'] > 0)->count();
        $rendah = collect($semua)->filter(fn ($x) => $x['selisih'] !== null && $x['selisih'] < 0)->count();
        $perGrup = collect($semua)->groupBy('grup')->map->count()->all();

        $baris = collect($semua);
        if ($arah) {
            $baris = $baris->filter(fn ($x) => $x['selisih'] !== null && ($arah === 'tinggi' ? $x['selisih'] > 0 : $x['selisih'] < 0));
        }
        if ($urut === 'selisih') {
            $baris = $baris->sortByDesc(fn ($x) => abs((float) ($x['selisih'] ?? 0)));
        } elseif ($urut === 'nama') {
            $baris = $baris->sortBy(fn ($x) => mb_strtolower($x['nama']));
        }

        return [
            'baris'       => $baris->values()->all(),
            'total_beda'  => count($semua),
            'tinggi'      => $tinggi,
            'rendah'      => $rendah,
            'per_grup'    => $perGrup,
            'total_selisih' => $baris->sum(fn ($x) => (float) ($x['selisih'] ?? 0)),
        ];
    }

    private function unduhRekapBeda(PenyesuaianHargaBatch $batch, array $rekap)
    {
        $judul = ['No', 'Kelompok', 'Nama Produk (Percetakan)', 'Produk Master', 'Label', 'Harga 2024 Percetakan', 'Harga 2024 Aplikasi (Harga Beli)', 'Selisih (Aplikasi - Percetakan)', 'Harga 2026 Pengajuan', 'Kenaikan % (2026 vs 2024)'];
        $rows = [];
        foreach ($rekap['baris'] as $x) {
            $rows[] = [
                $x['no'], $x['grup'], $x['nama'], $x['master'], $x['label'],
                $x['h24'], $x['app'], $x['selisih'], $x['h26'],
                $x['naik'] !== null ? round($x['naik'], 2) : null,
            ];
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Modules\Master\Exports\RekapPenyesuaianHargaExport($judul, $rows),
            'Rekap-Beda-dari-2024-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($batch->no_ra ?: $batch->id)) . '.xlsx'
        );
    }

    /** Pilihan dropdown "cocokkan ke produk Master" (id + teks), dipakai halaman Beli dan Jual. */
    private function opsiProdukMaster()
    {
        return Product::orderBy('name')->get(['id', 'name', 'label', 'jenis'])
            ->map(fn ($p) => ['id' => $p->id, 't' => trim($p->name . ($p->label ? ' (' . $p->label . ')' : '') . ($p->jenis ? ' - ' . $p->jenis : ''))])->values();
    }

    /** Pilih manual produk Master untuk satu baris (mis. nama di PDF salah ketik). Hanya sebelum ACC Beli. */
    public function cocokkanProduk(Request $request, int $id, int $baris)
    {
        $batch = PenyesuaianHargaBatch::findOrFail($id);
        if (! $batch->isBelumFinal()) {
            return back()->with('error', 'Produk hanya bisa dicocokkan selama import belum final (belum dipublikasi / ditolak).');
        }

        $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']], [
            'product_id.required' => 'Pilih produk dari dropdown.',
            'product_id.exists'   => 'Produk tidak ditemukan di Master.',
        ]);

        $r = $batch->rows()->findOrFail($baris);
        if ($r->diterapkan_pada || $r->disetujui_beli_pada) {
            return back()->with('error', 'Baris ini sudah di-ACC, tidak bisa diubah.');
        }

        $namaDokumen = (string) $r->nama;
        $r->product_id = (int) $request->input('product_id');
        $p = Product::find($r->product_id);
        // Nama di baris dibetulkan mengikuti nama produk Master (nama lama disebut di pesan di bawah)
        if ($p && trim((string) $p->name) !== '') {
            $r->nama = mb_substr((string) $p->name, 0, 200);
        }
        $r->save();

        $ganti = $p && $namaDokumen !== (string) $r->nama;

        return back()->with('success', 'Baris "' . e($namaDokumen) . '" dicocokkan ke produk <b>' . e($p->name ?? '') . '</b>' . ($p && $p->label ? ' (' . e($p->label) . ')' : '') . '.'
            . ($ganti ? ' Nama di baris diganti menjadi nama Master.' : ''));
    }

    /** Nama file PDF, mis. "Penyesuaian-Harga-Jual-Produk Suplier MBA_2026.pdf" (MBA = singkatan nama supplier). */
    private function namaBerkasPdf(PenyesuaianHargaBatch $batch, string $jenis): string
    {
        $nama  = preg_replace('/^\s*(PT|CV|UD)\b\.?\s*/i', '', (string) ($batch->supplier->nama_supplier ?? ''));
        $kata  = preg_split('/[^\pL\pN]+/u', $nama, -1, PREG_SPLIT_NO_EMPTY);
        $singkat = count($kata) > 1
            ? mb_strtoupper(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), $kata)))
            : ($kata[0] ?? '');
        $tahun = ($batch->berlaku_mulai ?? $batch->created_at)->format('Y');

        return 'Penyesuaian-Harga-' . $jenis . '-Produk' . ($singkat !== '' ? ' Suplier ' . $singkat : '') . '_' . $tahun . '.pdf';
    }

    /** Unduh PDF tabel yang sedang tampil (filter ikut terbawa). */
    public function pdf(Request $request)
    {
        $batch = PenyesuaianHargaBatch::findOrFail((int) $request->get('batch'));
        $data  = $this->dataTampilan($request, $batch);

        // Pratinjau persentase (sama dengan di layar): Harga Beli aplikasi x (1 + persen), dibulatkan. Hanya sebelum ACC Beli.
        $prat = [];
        $persenPdf = null;
        if ($batch->isMenunggu() && $request->filled('persen') && is_numeric($request->get('persen'))) {
            $persenPdf = (float) $request->get('persen');
            $bulat  = in_array((int) $request->get('bulat'), [0, 1, 100, 1000], true) ? (int) $request->get('bulat') : 100;
            $semua  = $request->get('cakupan') === 'semua';
            $ids    = array_filter(array_map('intval', explode(',', (string) $request->get('ids'))));
            foreach ($data['rows'] as $r) {
                $pr = $data['produk'][$r->id] ?? null;
                if (! $pr || $r->diterapkan_pada || $r->disetujui_beli_pada || ($data['sudah26'][$r->id] ?? false)) {
                    continue;
                }
                $app = $r->hargaBeliLama($pr);
                if ($app === null || (! $semua && ! in_array($r->id, $ids, true))) {
                    continue;
                }
                $baru = (float) $app * (1 + $persenPdf / 100);
                $prat[$r->id] = $bulat > 0 ? round($baru / $bulat) * $bulat : round($baru, 2);
            }
        }

        return Pdf::loadView('master::penyesuaian_harga.pdf', $data + ['batch' => $batch, 'prat' => $prat, 'persenPdf' => $persenPdf])
            ->setPaper('a4', 'landscape')
            // dibutuhkan untuk footer nomor halaman (skrip di pdf.blade.php)
            ->setOptions(['enable_php' => true, 'isPhpEnabled' => true])
            ->stream($this->namaBerkasPdf($batch, 'Beli'));
    }

    /** Import 3 file: surat permohonan + data perubahan Modul & Raport + data perubahan Seragam/Tas/KPK. */
    public function import(Request $request, PenyesuaianHargaPdfParser $parser)
    {
        $request->validate([
            'supplier_id'   => ['required', 'integer', 'exists:suppliers,id'],
            'surat'         => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'data'          => ['required', 'array', 'min:1', 'max:10'],
            'data.*'        => ['file', 'mimes:pdf,xls,xlsx,csv,txt', 'max:10240'],
            'lampiran'      => ['nullable', 'array', 'max:10'],
            'lampiran.*'    => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'judul'         => ['nullable', 'string', 'max:150'],
            'nomor_surat'   => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['nullable', 'date'],
            'berlaku_mulai' => ['required', 'date'],
            'catatan'       => ['nullable', 'string', 'max:1000'],
        ], [
            'supplier_id.required'            => 'Pilih supplier untuk RA ini.',
            'supplier_id.exists'              => 'Supplier tidak ditemukan di Master Suplier.',
            'surat.required'                  => 'Surat permohonan wajib diupload.',
            'berlaku_mulai.required'          => 'Tanggal berlaku harga wajib diisi (mis. 1 Desember).',
            'lampiran.*.mimes'                => 'Lampiran harus berformat PDF, JPG, PNG, Word, atau Excel.',
            'lampiran.*.max'                  => 'Setiap lampiran maksimal 10 MB.',
            'surat.mimes'                     => 'Surat harus berformat PDF, JPG, PNG, Word, atau Excel.',
            'data.required'                   => 'File data perubahan harga wajib diupload.',
            'data.*.mimes'                    => 'Data perubahan harus berformat Excel (xls/xlsx), CSV, atau PDF.',
            '*.max'                           => 'Ukuran tiap file maksimal 10 MB.',
        ]);

        if (PenyesuaianHargaBatch::whereIn('status', [PenyesuaianHargaBatch::MENUNGGU, PenyesuaianHargaBatch::MENUNGGU_JUAL])->exists()) {
            return back()->withInput()->with('error', 'Masih ada import yang menunggu ACC (Beli atau Jual). Setujui atau tolak dulu sebelum import baru.');
        }

        // 1) Baca semua PDF dulu; kalau gagal tidak ada yang tersimpan
        // Satu file berisi semua perubahan harga; kelompok (Modul / Seragam) ditebak per baris, bawaannya Modul & Raport
        $sumber = [];
        foreach ((array) $request->file('data') as $i => $f) {
            $sumber['data' . $i] = [$f, PenyesuaianHargaData::GRUP_MODUL];
        }
        $baris = [];
        $peringatan = [];
        try {
            foreach ($sumber as $jenis => [$file, $grup]) {
                if (! $file) {
                    continue;
                }
                $ext = strtolower($file->getClientOriginalExtension());
                $hasil = in_array($ext, ['xls', 'xlsx', 'csv', 'txt'], true)
                    ? $parser->bacaExcel($file->getRealPath(), $ext)
                    : $parser->bacaFile($file->getRealPath());
                if (count($hasil['rows']) === 0) {
                    \Illuminate\Support\Facades\Log::warning('Import penyesuaian harga: tidak ada baris terbaca', [
                        'file' => $file->getClientOriginalName(), 'contoh' => $hasil['teks_contoh'] ?? '',
                    ]);
                    if (! isset($hasil['teks_panjang'])) {
                        $sebab = 'Pastikan ada kolom nama produk, Harga 2024, dan Harga 2026 (angka harga minimal 500).';
                    } elseif ($hasil['teks_panjang'] === 0) {
                        $sebab = 'PDF ini tidak berisi teks (kemungkinan hasil scan/gambar).';
                    } else {
                        $sebab = 'Teks yang terbaca (400 karakter pertama): ' . $hasil['teks_contoh'];
                    }

                    return back()->withInput()->with('error', "Tidak ada baris harga yang terbaca dari file \"" . $file->getClientOriginalName() . "\". {$sebab}");
                }
                foreach ($hasil['rows'] as $r) {
                    // Kelompok ditebak dari judul bagian, nama sheet, lalu nama produk (kaos/seragam/tas/KPK = Seragam); selain itu Modul & Raport
                    $g = $this->grupDariTeks($r['bagian'] ?? '') ?? $this->grupDariTeks($r['sheet'] ?? '')
                        ?? $this->grupDariTeks($r['nama']) ?? $grup;
                    $baris[] = [
                        'no'         => $r['no'],
                        'nama'       => $r['nama'],
                        'harga_2024' => $r['harga_2024'],
                        'harga_2026' => $r['harga_2026'],
                        'grup'       => $g,
                    ];
                }
                foreach ($hasil['peringatan'] as $w) {
                    $peringatan[] = "{$grup}: {$w}";
                }
            }

            // Nomor urut harus unik per kelompok; kalau ada yang kembar (mis. dua sheet), nomori ulang
            foreach (array_unique(array_column($baris, 'grup')) as $g) {
                $idx = array_keys(array_filter($baris, fn ($b) => $b['grup'] === $g));
                $nos = array_map(fn ($i) => $baris[$i]['no'], $idx);
                if (count($nos) !== count(array_unique($nos))) {
                    foreach ($idx as $urut => $i) {
                        $baris[$i]['no'] = $urut + 1;
                    }
                }
            }

            // Nomor/tanggal surat: isi otomatis dari PDF surat bila kolomnya dikosongkan
            $nomor   = $request->input('nomor_surat');
            $tanggal = $request->input('tanggal_surat');
            $surat   = $request->file('surat');
            if ((! $nomor || ! $tanggal) && strtolower($surat->getClientOriginalExtension()) === 'pdf') {
                try {
                    $info = $parser->infoSurat($parser->teksDariFile($surat->getRealPath()));
                    $nomor   = $nomor ?: $info['nomor_surat'];
                    $tanggal = $tanggal ?: $info['tanggal_surat'];
                } catch (\Throwable $e) {
                    // surat scan / tidak terbaca: isi manual saja
                }
            }
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // 2) Simpan batch, berkas, dan baris data
        $batch = DB::transaction(function () use ($request, $sumber, $baris, $nomor, $tanggal) {
            $batch = PenyesuaianHargaBatch::create([
                'no_ra'         => PenyesuaianHargaBatch::buatNoRa(),
                'supplier_id'   => (int) $request->input('supplier_id'),
                'judul'         => $request->filled('judul') ? trim($request->input('judul')) : null,
                // tidak diisi & tidak terbaca dari PDF = nomor surat otomatis
                'nomor_surat'   => filled(trim((string) $nomor))
                    ? trim($nomor)
                    : PenyesuaianHargaBatch::buatNomorSurat((int) $request->input('supplier_id'), $tanggal),
                'tanggal_surat' => $tanggal,
                'berlaku_mulai' => $request->input('berlaku_mulai'),
                'catatan'       => $request->input('catatan'),
                'status'        => PenyesuaianHargaBatch::MENUNGGU,
                'created_by'    => Auth::id(),
            ]);

            $berkas = ['surat' => $request->file('surat')]
                + array_map(fn ($s) => $s[0], $sumber);
            foreach ($berkas as $jenis => $f) {
                if (! $f) {
                    continue;
                }
                $batch->files()->create([
                    'jenis'  => str_starts_with($jenis, 'data') ? 'data' : $jenis,
                    'path'   => $f->store('penyesuaian-harga', 'local'),
                    'nama'   => $f->getClientOriginalName(),
                    'ukuran' => $f->getSize(),
                ]);
            }

            foreach ((array) $request->file('lampiran') as $f) {
                if (! $f) {
                    continue;
                }
                $batch->files()->create([
                    'jenis'  => 'lampiran',
                    'path'   => $f->store('penyesuaian-harga', 'local'),
                    'nama'   => $f->getClientOriginalName(),
                    'ukuran' => $f->getSize(),
                ]);
            }

            foreach ($baris as $r) {
                $batch->rows()->create([
                    'grup'       => $r['grup'],
                    'no'         => $r['no'],
                    'nama'       => $r['nama'],
                    'harga_2024' => $r['harga_2024'],
                    'harga_2026' => $r['harga_2026'],
                ]);
            }

            // Simpan pemetaan produk yang cocok otomatis
            $rows = $batch->rows()->get();
            foreach ($this->produkPerBaris($rows) as $rowId => $info) {
                if ($info['produk']) {
                    PenyesuaianHarga::whereKey($rowId)->update(['product_id' => $info['produk']->id]);
                }
            }

            return $batch;
        });

        $pesan = 'Import berhasil: <b>' . count($baris) . '</b> item terbaca. Periksa perbandingan di bawah, lalu ACC agar harga dipublikasikan.';
        if ($peringatan) {
            $pesan .= '<br>Perhatian: ' . e(implode(' ', $peringatan));
        }
        if (! $batch->nomor_surat) {
            $pesan .= '<br>Nomor surat tidak terbaca otomatis (surat berupa gambar/scan). Isi lewat tombol <b>Ubah info</b> di bawah.';
        }

        return redirect()->route('penyesuaian-harga.show', $batch->id)->with('success', $pesan);
    }

    private const PESAN_KEPUTUSAN = [
        'keputusan.required' => 'Pilih ✓ atau ✗ pada setiap produk dulu.',
        'keputusan.min'      => 'Pilih ✓ atau ✗ pada setiap produk dulu.',
    ];

    private const PESAN_KOLOM = 'Kolom database untuk penolakan per produk belum ada. Jalankan SQL ditolak_beli_pada / ditolak_jual_pada (atau php artisan migrate) dulu.';

    private function kolomTolakAda(): bool
    {
        return Schema::hasColumn('penyesuaian_harga', 'ditolak_beli_pada')
            && Schema::hasColumn('penyesuaian_harga', 'ditolak_jual_pada');
    }

    /** Keputusan per baris dari tombol ✓ / ✗: [id baris => 'acc' | 'tolak']. */
    private function bacaKeputusan(Request $request): array
    {
        $hasil = [];
        foreach ((array) $request->input('keputusan', []) as $id => $v) {
            if ($v === 'acc' || $v === 'tolak') {
                $hasil[(int) $id] = $v;
            }
        }

        return $hasil;
    }

    /** Semua baris yang wajib diputuskan harus sudah dipilih; kalau belum, tidak ada yang disimpan. */
    private function pastikanLengkap($rows, array $keputusan): void
    {
        $kurang = $rows->filter(fn ($r) => ! isset($keputusan[$r->id]));
        if ($kurang->isNotEmpty()) {
            throw new \RuntimeException('Belum disimpan: masih ' . $kurang->count() . ' produk belum dipilih ✓ atau ✗ (mis. '
                . $kurang->take(3)->pluck('nama')->implode(', ') . ').');
        }
    }

    /**
     * ACC BELI: setiap baris diputuskan ✓ (acc) atau ✗ (tolak), disimpan sekali submit.
     * ✓ = Harga BELI langsung masuk ke Master Product; ✗ = harga tidak berubah. Harga jual tetap lama sampai ACC Jual.
     */
    public function setujui(Request $request, int $id)
    {
        $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
            'keputusan'   => ['required', 'array', 'min:1'],
            'keputusan.*' => ['in:acc,tolak'],
            'tanggal_acc' => ['required', 'date', 'before_or_equal:today'],
            'bukti_acc'   => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // TODO: nanti diwajibkan (dokumen bertanda tangan)
        ], self::PESAN_ACC + self::PESAN_KEPUTUSAN);

        if (! $this->kolomTolakAda()) {
            return back()->with('error', self::PESAN_KOLOM);
        }
        $keputusan = $this->bacaKeputusan($request);

        try {
            $jumlah = 0;
            $ditolak = 0;

            DB::transaction(function () use ($request, $id, $keputusan, &$jumlah, &$ditolak) {
                $batch = PenyesuaianHargaBatch::lockForUpdate()->findOrFail($id);

                if (! $batch->isBelumFinal()) {
                    throw new \RuntimeException('Import ini sudah final (dipublikasikan atau ditolak), ACC Beli tidak bisa ditambah.');
                }
                if (! self::BOLEH_SETUJUI_SENDIRI && $batch->created_by === Auth::id()) {
                    throw new \RuntimeException('Import tidak boleh di-ACC oleh orang yang meng-importnya.');
                }

                // ACC Beli berdiri sendiri: Harga Beli langsung masuk ke Master Product (kolom harga beli / NILAI HARGA Supplier).
                // Harga Jual TIDAK disentuh; baru berubah setelah ACC Jual.
                // Baris yang sudah diputuskan sebelumnya tidak diproses ulang.
                // Wajib diputuskan: produk ketemu dan harga belinya belum sama dengan harga penyesuaian
                $wajib = $this->barisPerluBeli($batch);
                $peta = $this->produkPerBaris($wajib);
                if ($wajib->isEmpty()) {
                    throw new \RuntimeException('Tidak ada produk yang perlu diputuskan.');
                }
                $this->pastikanLengkap($wajib, $keputusan);

                $jumlah = 0;
                $ditolak = 0;
                foreach ($wajib as $r) {
                    if ($keputusan[$r->id] === 'tolak') {
                        $r->ditolak_beli_pada = now();
                        $r->save();
                        $ditolak++;
                        continue;
                    }
                    $p = $peta[$r->id]['produk'];
                    $p = Product::lockForUpdate()->find($p->id);
                    if (! $p) {
                        continue;
                    }

                    $r->disetujui_beli_pada = now();
                    if (! $r->beliDiterapkan() && ! $this->sudahMengikuti2026($r, $p)) {
                        $r->product_id = $p->id;
                        $r->harga_beli_sebelum = $p->harga_beli;
                        // update langsung (tanpa event model) supaya harga jual benar-benar tidak tersentuh
                        Product::whereKey($p->id)->update([
                            'harga_beli'        => $r->harga_2026,
                            'harga_diubah_pada' => now(),
                            'harga_batch_id'    => $batch->id,
                        ]);
                    }
                    $r->save();
                    $jumlah++;
                }

                $status = $this->hitungStatus($batch);
                $ubah = ['status' => $status];
                if ($jumlah > 0) {
                    $ubah += [
                        'acc_beli_by'      => Auth::id(),
                        'acc_beli_at'      => now(),
                        'tanggal_acc_beli' => $request->input('tanggal_acc'),
                        'catatan_beli'     => $request->filled('catatan') ? $request->input('catatan') : $batch->catatan_beli,
                    ];
                }
                if ($status === PenyesuaianHargaBatch::DITOLAK) {
                    $ubah += [
                        'reviewed_by'    => Auth::id(),
                        'reviewed_at'    => now(),
                        'catatan_review' => $request->filled('catatan') ? $request->input('catatan') : 'Keputusan Beli dan Jual sudah lengkap, tanpa ACC Jual',
                    ];
                }
                $batch->update($ubah);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->simpanBuktiAcc(PenyesuaianHargaBatch::findOrFail($id), 'beli', $request->file('bukti_acc'));

        $pesan = "Keputusan Beli disimpan: <b>{$jumlah}</b> produk di-ACC, <b>{$ditolak}</b> ditolak.";
        $pesan .= $jumlah > 0
            ? ' Harga beli yang di-ACC sudah masuk ke Master Product. Harga jual tidak ikut berubah (diputuskan terpisah di menu Quotation &rarr; Jual).'
            : ' Harga di Master Product tidak berubah.';

        return back()->with('success', $pesan);
    }

    private const PESAN_BATAL = [
        'alasan.required' => 'Alasan pembatalan wajib diisi.',
        'alasan.min'      => 'Alasan pembatalan minimal 5 huruf.',
    ];

    /** Batalkan ACC Beli: Harga Beli di Master Product kembali ke harga sebelum ACC, import bisa diperbaiki lalu di-ACC ulang. */
    public function batalAccBeli(Request $request, int $id)
    {
        $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:200']], self::PESAN_BATAL);

        try {
            $kembali = 0;
            $dilewati = [];

            DB::transaction(function () use ($request, $id, &$kembali, &$dilewati) {
                $batch = PenyesuaianHargaBatch::lockForUpdate()->findOrFail($id);

                // boleh juga saat dokumen berstatus ditolak karena Jual: ACC Beli berdiri sendiri
                $adaTolak = $this->kolomTolakAda() && $batch->rows()->whereNotNull('ditolak_beli_pada')->exists();
                if (! $adaTolak && ! $batch->rows()->whereNotNull('disetujui_beli_pada')->exists()) {
                    throw new \RuntimeException('Belum ada keputusan Beli yang bisa dibatalkan.');
                }

                $rows = $batch->rows()->whereNotNull('disetujui_beli_pada')->get();
                $peta = $this->produkPerBaris($rows);

                foreach ($rows as $r) {
                    $p = $peta[$r->id]['produk'] ?? null;
                    $p = $p ? Product::lockForUpdate()->find($p->id) : null;

                    // Harga ditulis oleh ACC ini? (produk baru: harga sebelumnya kosong, dikenali dari penanda batch)
                    $ditulis = $p && ($r->harga_beli_sebelum !== null || (int) $p->harga_batch_id === $batch->id);

                    if ($ditulis) {
                        if (round((float) $p->harga_beli) === round((float) $r->harga_2026)) {
                            // penanda dikembalikan ke penyesuaian yang sudah diterapkan sebelumnya (kalau ada)
                            $dulu = PenyesuaianHarga::where('product_id', $p->id)->where('batch_id', '!=', $batch->id)
                                ->whereNotNull('diterapkan_pada')->orderByDesc('diterapkan_pada')->first();
                            // update langsung (tanpa event model) supaya harga jual tidak ikut terisi otomatis
                            $ubah = ['harga_beli' => $r->harga_beli_sebelum];
                            // kalau ACC Jual import ini masih berlaku, penanda produk tetap milik import ini
                            if (! $r->diterapkan_pada) {
                                $ubah['harga_batch_id']    = $dulu?->batch_id;
                                $ubah['harga_diubah_pada'] = $dulu?->diterapkan_pada;
                            }
                            Product::whereKey($p->id)->update($ubah);
                            $kembali++;
                        } else {
                            $dilewati[] = $r->nama;   // sudah diubah lagi setelah ACC: jangan ditimpa
                        }
                    }

                    $r->disetujui_beli_pada = null;
                    $r->harga_beli_sebelum = null;
                    $r->save();
                }

                if ($this->kolomTolakAda()) {
                    $batch->rows()->update(['ditolak_beli_pada' => null]);
                }

                $batch->update([
                    'status'           => $this->hitungStatus($batch),
                    'acc_beli_by'      => null,
                    'acc_beli_at'      => null,
                    'tanggal_acc_beli' => null,
                    'catatan_beli'     => null,
                ]);

                RumusHargaLog::catat($batch, 'batal_beli', null, 'ACC Beli dibatalkan, ' . $kembali . ' harga dikembalikan. Alasan: ' . $request->input('alasan'));
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "ACC Beli dibatalkan. Harga beli <b>{$kembali}</b> produk kembali ke harga sebelumnya." . $this->pesanDilewati($dilewati));
    }

    /** Batalkan ACC Jual: Harga Jual kembali ke harga sebelum ACC Jual. ACC Beli tetap berlaku. */
    public function batalAccJual(Request $request, int $id)
    {
        $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:200']], self::PESAN_BATAL);

        try {
            $kembali = 0;
            $dilewati = [];

            DB::transaction(function () use ($request, $id, &$kembali, &$dilewati) {
                $batch = PenyesuaianHargaBatch::lockForUpdate()->findOrFail($id);

                if ($batch->status === PenyesuaianHargaBatch::DITOLAK) {
                    throw new \RuntimeException('Import ini berstatus Ditolak. Batalkan penolakannya dulu.');
                }
                $adaTolak = $this->kolomTolakAda() && $batch->rows()->whereNotNull('ditolak_jual_pada')->exists();
                if (! $adaTolak && ! $batch->rows()->whereNotNull('diterapkan_pada')->exists()) {
                    throw new \RuntimeException('Belum ada keputusan Jual yang bisa dibatalkan.');
                }
                if ($this->adaBatchLebihBaru($batch)) {
                    throw new \RuntimeException('Tidak bisa dibatalkan karena ada perubahan harga lain yang lebih baru atau masih berjalan.');
                }

                $rows = $batch->rows()->whereNotNull('diterapkan_pada')->get();
                foreach ($rows as $r) {
                    $p = $r->product_id ? Product::lockForUpdate()->find($r->product_id) : null;
                    if ($p) {
                        if (round((float) $p->harga_jual) === round((float) $r->harga_jual_baru)) {
                            $ubah = ['harga_jual' => $r->harga_jual_sebelum];
                            // produk baru (belum punya harga sama sekali sebelumnya): keluar lagi dari Rekap sampai di-ACC Jual
                            if ($r->harga_jual_sebelum === null && $r->harga_beli_sebelum === null && Schema::hasColumn('products', 'belum_acc')) {
                                $ubah['belum_acc'] = 1;
                            }
                            Product::whereKey($p->id)->update($ubah);
                            $kembali++;
                        } else {
                            $dilewati[] = $r->nama;
                        }
                    }

                    // Import ini hanya mengubah harga jual produk ini: penanda produk dikembalikan ke yang sebelumnya
                    if ($p && ! $r->beliSudahMasuk()) {
                        $dulu = PenyesuaianHarga::where('product_id', $p->id)->where('batch_id', '!=', $batch->id)
                            ->whereNotNull('diterapkan_pada')->orderByDesc('diterapkan_pada')->first();
                        Product::whereKey($p->id)->update([
                            'harga_batch_id'    => $dulu?->batch_id,
                            'harga_diubah_pada' => $dulu?->diterapkan_pada,
                        ]);
                    }

                    $r->harga_jual_sebelum = null;
                    $r->harga_jual_baru = null;
                    $r->diterapkan_pada = null;
                    $r->save();
                }

                if ($this->kolomTolakAda()) {
                    $batch->rows()->update(['ditolak_jual_pada' => null]);
                }

                $batch->update([
                    'status'           => $this->hitungStatus($batch),
                    'reviewed_by'      => null,
                    'reviewed_at'      => null,
                    'published_at'     => null,
                    'tanggal_acc_jual' => null,
                    'catatan_review'   => null,
                ]);

                RumusHargaLog::catat($batch, 'batal_jual', null, 'ACC Jual dibatalkan, ' . $kembali . ' harga dikembalikan. Alasan: ' . $request->input('alasan'));
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "ACC Jual dibatalkan. Harga jual <b>{$kembali}</b> produk kembali ke harga sebelumnya." . $this->pesanDilewati($dilewati));
    }

    /** Membuka lagi import yang ditolak. Tolak tidak mengubah harga, jadi di sini juga tidak ada harga yang diubah. */
    public function batalTolak(Request $request, int $id)
    {
        $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:200']], self::PESAN_BATAL);

        try {
            $status = DB::transaction(function () use ($request, $id) {
                $batch = PenyesuaianHargaBatch::lockForUpdate()->findOrFail($id);
                if ($batch->status !== PenyesuaianHargaBatch::DITOLAK) {
                    throw new \RuntimeException('Import ini tidak berstatus Ditolak.');
                }

                if ($this->kolomTolakAda()) {
                    // keputusan di tahap yang belum menghasilkan ACC dikosongkan supaya bisa dipilih ulang
                    if (! $batch->rows()->whereNotNull('diterapkan_pada')->exists()) {
                        $batch->rows()->update(['ditolak_jual_pada' => null]);
                    }
                    if (! $batch->rows()->whereNotNull('disetujui_beli_pada')->exists()) {
                        $batch->rows()->update(['ditolak_beli_pada' => null]);
                    }
                }
                $status = $this->hitungStatus($batch);

                $batch->update([
                    'status'         => $status,
                    'reviewed_by'    => null,
                    'reviewed_at'    => null,
                    'catatan_review' => null,
                ]);

                RumusHargaLog::catat($batch, 'batal_tolak', null, 'Penolakan dibatalkan. Alasan: ' . $request->input('alasan'));

                return $status;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penolakan dibatalkan. Import ini kembali ' .
            ($status === PenyesuaianHargaBatch::MENUNGGU_JUAL ? 'menunggu ACC Jual.' : 'menunggu ACC Beli.') .
            ' Harga di Master Product tidak berubah.');
    }

    /**
     * Keterangan di bawah setiap nominal pada halaman Beli dan Jual: tahun harga + tanggal rilis (tanggal ACC).
     * Harga lama: dari penyesuaian sebelumnya yang sudah di-ACC; belum pernah = harga 2024 (tanpa tanggal rilis).
     */
    private function ketHarga($rows, array $produk, array $sudah26, ?PenyesuaianHargaBatch $batch): array
    {
        if (! $batch) {
            return [];
        }

        $tgl    = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '-';
        $urutan = fn ($b) => ($b->berlaku_mulai ?? $b->created_at)->format('Y-m-d') . sprintf('%08d', $b->id);
        $tahun  = fn ($b) => ($b->berlaku_mulai ?? $b->created_at)->format('Y');

        // penyesuaian sebelum import ini, terbaru di depan
        $riwayat = PenyesuaianHarga::with('batch')
            ->whereIn('product_id', collect($produk)->pluck('id')->unique()->values())
            ->where('batch_id', '!=', $batch->id)
            ->where(fn ($q) => $q->whereNotNull('disetujui_beli_pada')->orWhereNotNull('diterapkan_pada'))
            ->get()
            ->filter(fn ($x) => $x->batch && $urutan($x->batch) < $urutan($batch))
            ->sortByDesc(fn ($x) => $urutan($x->batch))
            ->groupBy('product_id');

        $berlaku = 'Berlaku ' . $tgl($batch->berlaku_mulai ?? $batch->created_at);
        $hasil = [];
        foreach ($rows as $r) {
            $p    = $produk[$r->id] ?? null;
            $dulu = $p ? ($riwayat[$p->id] ?? collect()) : collect();
            $awal = ['tahun' => '2024', 'ket' => null];   // harga 2024: tanpa tanggal rilis

            $b = $dulu->first(fn ($x) => $x->beliSudahMasuk());
            $beliLama = $b ? ['tahun' => $tahun($b->batch), 'ket' => 'Rilis ' . $tgl($b->batch->tanggal_acc_beli ?? $b->batch->acc_beli_at)] : $awal;
            $j = $dulu->first(fn ($x) => $x->diterapkan_pada !== null);
            $jualLama = $j ? ['tahun' => $tahun($j->batch), 'ket' => 'Rilis ' . $tgl($j->batch->tanggal_acc_jual ?? $j->batch->published_at)] : $awal;

            $beliOk = $r->beliSudahMasuk();
            $hasil[$r->id] = [
                'dokumen'   => $beliLama,
                // harga beli di aplikasi sudah sama dengan harga penyesuaian: tahunnya ikut tahun yang baru
                'beli_lama' => ($sudah26[$r->id] ?? false) ? ['tahun' => $tahun($batch), 'ket' => $berlaku] : $beliLama,
                'jual_lama' => $jualLama,
                'beli_baru' => ['tahun' => $tahun($batch), 'ket' => $beliOk ? 'Rilis ' . $tgl($batch->tanggal_acc_beli ?? $batch->acc_beli_at) : $berlaku],
                'jual_baru' => ['tahun' => $tahun($batch), 'ket' => $r->diterapkan_pada ? 'Rilis ' . $tgl($batch->tanggal_acc_jual ?? $batch->published_at) : $berlaku],
            ];
        }

        return $hasil;
    }

    /** Ada import lain yang di-ACC Jual sesudah import ini? */
    private function adaBatchLebihBaru(PenyesuaianHargaBatch $batch): bool
    {
        // hanya import yang ACC Jual-nya lebih baru; yang masih menunggu belum mengubah harga jual
        return PenyesuaianHargaBatch::where('id', '!=', $batch->id)
            ->where('published_at', '>', $batch->published_at)->exists();
    }

    private function pesanDilewati(array $nama): string
    {
        if (! $nama) {
            return '';
        }

        return ' <b>' . count($nama) . '</b> produk tidak dikembalikan karena harganya sudah diubah lagi: '
            . e(implode(', ', array_slice($nama, 0, 5))) . (count($nama) > 5 ? ', dll.' : '.');
    }

    /** Jumlah baris yang masih bisa di-ACC Beli (produk ketemu, belum di-ACC, harga beli belum sama dengan 2026). */
    private function sisaAccBeli(PenyesuaianHargaBatch $batch): int
    {
        return $batch->isBelumFinal() ? $this->barisPerluBeli($batch)->count() : 0;
    }

    /** Baris yang belum diputuskan di tahap Beli. */
    private function barisPerluBeli(PenyesuaianHargaBatch $batch)
    {
        $rows = $batch->rows()->get()->reject(fn ($r) => $r->beliSudahMasuk() || $r->ditolak_beli_pada !== null);
        $peta = $this->produkPerBaris($rows);

        return $rows->filter(function ($r) use ($peta) {
            $p = $peta[$r->id]['produk'] ?? null;

            return $p && ! $this->sudahMengikuti2026($r, $p);
        });
    }

    /** Baris yang belum diputuskan di tahap Jual (tidak tergantung ACC Beli). */
    private function barisPerluJual(PenyesuaianHargaBatch $batch)
    {
        $rows = $batch->rows()->get()->reject(fn ($r) => $r->diterapkan_pada !== null || $r->ditolak_jual_pada !== null);
        $peta = $this->produkPerBaris($rows);

        return $rows->filter(fn ($r) => (bool) ($peta[$r->id]['produk'] ?? null));
    }

    /**
     * Status dokumen dari dua tahap yang berdiri sendiri:
     * Beli belum lengkap = menunggu; Beli lengkap, Jual belum = menunggu_jual;
     * keduanya lengkap = dipublikasi (ada ACC Jual) atau ditolak (tanpa ACC Jual).
     */
    private function hitungStatus(PenyesuaianHargaBatch $batch): string
    {
        if ($this->barisPerluBeli($batch)->isNotEmpty()) {
            return PenyesuaianHargaBatch::MENUNGGU;
        }
        if ($this->barisPerluJual($batch)->isNotEmpty()) {
            return PenyesuaianHargaBatch::MENUNGGU_JUAL;
        }

        return $batch->rows()->whereNotNull('diterapkan_pada')->exists()
            ? PenyesuaianHargaBatch::DIPUBLIKASI
            : PenyesuaianHargaBatch::DITOLAK;
    }

    /**
     * Penghitung persentase (tambahan, sementara): Harga 2026 (= harga beli baru) dihitung dari Harga Beli aplikasi sekarang
     * dikali (1 + persen), dibulatkan. Hanya sebelum ACC Beli. Harga 2026 dari dokumen disimpan di harga_2026_asli
     * supaya bisa dikembalikan. Import dokumen dan alur ACC lama tidak berubah.
     */
    public function hitungPersen(Request $request, int $id)
    {
        $request->validate([
            'persen'    => ['required', 'numeric', 'between:-90,500'],
            'cakupan'   => ['required', 'in:dicentang,semua'],
            'pembulatan' => ['required', 'in:0,1,100,1000'],
            'ids'       => ['nullable', 'array'],
            'ids.*'     => ['integer'],
        ], ['persen.required' => 'Isi persentase.', 'persen.numeric' => 'Persentase harus angka.', 'persen.between' => 'Persentase di luar batas wajar.']);

        if (! Schema::hasColumn('penyesuaian_harga', 'harga_2026_asli')) {
            return back()->with('error', 'Jalankan dulu: php artisan migrate (kolom harga_2026_asli belum ada).');
        }

        $batch = PenyesuaianHargaBatch::findOrFail($id);
        if (! $batch->isMenunggu()) {
            return back()->with('error', 'Penghitung persentase hanya bisa dipakai sebelum ACC Beli.');
        }

        $persen = (float) $request->input('persen');
        $bulat  = (int) $request->input('pembulatan');
        $rows   = $batch->rows()->whereNull('diterapkan_pada')->whereNull('disetujui_beli_pada')->get();
        if ($request->input('cakupan') === 'dicentang') {
            $ids  = array_map('intval', (array) $request->input('ids', []));
            $rows = $rows->whereIn('id', $ids);
            if ($rows->isEmpty()) {
                return back()->with('error', 'Centang minimal satu produk, atau pilih cakupan "Semua produk".');
            }
        }

        $peta = $this->produkPerBaris($rows);
        $jumlah = 0;
        $tanpaProduk = 0;
        DB::transaction(function () use ($rows, $peta, $persen, $bulat, &$jumlah, &$tanpaProduk) {
            foreach ($rows as $r) {
                $p = $peta[$r->id]['produk'] ?? null;
                if (! $p || $p->harga_beli === null) {
                    $tanpaProduk++;
                    continue;
                }
                $baru = (float) $p->harga_beli * (1 + $persen / 100);
                $baru = $bulat > 0 ? round($baru / $bulat) * $bulat : round($baru, 2);

                if ($r->harga_2026_asli === null) {
                    $r->harga_2026_asli = $r->harga_2026;
                }
                $r->harga_2026 = $baru;
                $r->product_id = $p->id;
                $r->save();
                $jumlah++;
            }
        });

        $msg = "Harga 2026 dihitung ulang untuk <b>{$jumlah}</b> produk (Harga Beli aplikasi " . ($persen >= 0 ? '+' : '') . rtrim(rtrim(number_format($persen, 2, ',', '.'), '0'), ',') . '%).';
        if ($tanpaProduk) {
            $msg .= " {$tanpaProduk} produk dilewati (belum ketemu di Master Product / harga beli kosong).";
        }
        return back()->with('success', $msg . ' Periksa angkanya, lalu ACC Beli seperti biasa. Tombol "Kembalikan ke harga dokumen" membatalkannya.');
    }

    /** Batalkan hitungan persentase: Harga 2026 kembali ke angka dari dokumen percetakan. */
    public function kembalikanPersen(Request $request, int $id)
    {
        if (! Schema::hasColumn('penyesuaian_harga', 'harga_2026_asli')) {
            return back()->with('error', 'Kolom harga_2026_asli belum ada (jalankan php artisan migrate).');
        }
        $batch = PenyesuaianHargaBatch::findOrFail($id);
        if (! $batch->isMenunggu()) {
            return back()->with('error', 'Hanya bisa dikembalikan sebelum ACC Beli.');
        }

        $jumlah = 0;
        DB::transaction(function () use ($batch, &$jumlah) {
            foreach ($batch->rows()->whereNotNull('harga_2026_asli')->whereNull('diterapkan_pada')->whereNull('disetujui_beli_pada')->get() as $r) {
                $r->harga_2026 = $r->harga_2026_asli;
                $r->harga_2026_asli = null;
                $r->save();
                $jumlah++;
            }
        });

        return back()->with('success', "Harga 2026 dikembalikan ke angka dokumen untuk <b>{$jumlah}</b> produk.");
    }

    /** ACC JUAL: harga jual baru dipublikasikan ke Master Product (harga beli sudah masuk sejak ACC Beli). Hanya baris yang sudah di-ACC Beli. */
    /**
     * Simpan harga jual MANUAL (per satuan, tanpa rumus) untuk baris yang diisi. Kolom dikosongkan = kembali ke rumus.
     * Hanya selama import belum dipublikasi, dan hanya baris yang belum berlaku.
     */
    public function simpanHargaManual(Request $request, int $id)
    {
        $request->validate([
            'harga_manual'   => ['required', 'array'],
            'harga_manual.*' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ], ['harga_manual.*.numeric' => 'Harga manual harus berupa angka.', 'harga_manual.*.min' => 'Harga manual tidak boleh minus.']);

        $batch = PenyesuaianHargaBatch::findOrFail($id);
        if (! ($batch->isMenunggu() || $batch->isMenungguJual())) {
            return back()->with('error', 'Harga manual hanya bisa diubah sebelum import ini dipublikasi.');
        }

        $diisi = 0;
        $dikosongkan = 0;
        foreach ($request->input('harga_manual') as $rid => $nilai) {
            $r = PenyesuaianHarga::where('batch_id', $id)->whereNull('diterapkan_pada')->find((int) $rid);
            if (! $r) {
                continue;
            }
            $nilai = is_string($nilai) ? trim($nilai) : $nilai;
            $baru = ($nilai === null || $nilai === '') ? null : round((float) $nilai, 2);
            if ($baru === null && $r->harga_jual_manual === null) {
                continue;
            }
            if ($baru !== null && $r->harga_jual_manual !== null && (float) $r->harga_jual_manual === $baru) {
                continue;
            }
            $r->harga_jual_manual = $baru;
            $r->save();
            $baru === null ? $dikosongkan++ : $diisi++;
        }

        return back()->with('success', "Harga manual disimpan: {$diisi} produk diisi, {$dikosongkan} dikembalikan ke rumus.");
    }

    /** Halaman edit satu produk dari Penyesuaian Jual: data produk hanya dibaca, yang bisa diubah hanya Role (dropdown). */
    public function editJual(int $id, int $baris)
    {
        $batch = PenyesuaianHargaBatch::findOrFail($id);
        $r = PenyesuaianHarga::where('batch_id', $id)->findOrFail($baris);
        $p = $this->produkPerBaris(collect([$r]))[$r->id]['produk'] ?? null;
        if (! $p) {
            return redirect()->route('penyesuaian-harga-jual.show', $id)->with('error', 'Produk untuk baris ini belum ketemu di Master Product.');
        }

        $opsiRole = Product::rekap()->whereNotNull('role')->where('role', '!=', '')->distinct()->orderBy('role')->pluck('role')
            ->merge(['jual', 'tidak_dijual', 'stock'])->unique()->values();

        return view('master::penyesuaian_harga.edit_jual', ['batch' => $batch, 'baris' => $r, 'p' => $p, 'opsiRole' => $opsiRole]);
    }

    /** Isi/ubah Role produk dari halaman Penyesuaian Jual (tanpa menunggu ACC). Tampil di Rekap. */
    public function simpanRole(Request $request, int $id, int $baris)
    {
        $request->validate(['role' => ['nullable', 'string', 'max:100']]);

        $r = PenyesuaianHarga::where('batch_id', $id)->findOrFail($baris);
        $p = $this->produkPerBaris(collect([$r]))[$r->id]['produk'] ?? null;
        if (! $p) {
            return back()->with('error', 'Produk untuk baris ini belum ketemu di Master Product.');
        }

        $role = str_replace(' ', '_', strtolower(trim((string) $request->input('role'))));
        $p = Product::findOrFail($p->id);
        $p->role = $role === '' ? null : $role;
        $p->save();

        return redirect()->route('penyesuaian-harga-jual.show', $id)->with('success', 'Role ' . $p->label . ' disimpan' . ($role === '' ? ' (dikosongkan).' : ': ' . ucfirst(str_replace('_', ' ', $role)) . '.'));
    }

    public function setujuiJual(Request $request, int $id)
    {
        $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
            'keputusan'   => ['required', 'array', 'min:1'],
            'keputusan.*' => ['in:acc,tolak'],
            'role'    => ['nullable', 'array'],
            'role.*'  => ['nullable', 'string', 'max:100'],
            'tanggal_acc' => ['required', 'date', 'before_or_equal:today'],
            'bukti_acc'   => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // TODO: nanti diwajibkan (dokumen bertanda tangan)
        ], self::PESAN_ACC + self::PESAN_KEPUTUSAN);

        if (! $this->kolomTolakAda()) {
            return back()->with('error', self::PESAN_KOLOM);
        }
        $keputusan = $this->bacaKeputusan($request);
        $peranBaris = (array) $request->input('role', []);

        try {
            $jumlah = 0;
            $dilewati = 0;
            $ditolak = 0;

            DB::transaction(function () use ($request, $id, $keputusan, $peranBaris, &$jumlah, &$dilewati, &$ditolak) {
                $batch = PenyesuaianHargaBatch::lockForUpdate()->findOrFail($id);

                if (! $batch->isBelumFinal()) {
                    throw new \RuntimeException('Import ini sudah final (dipublikasikan atau ditolak).');
                }
                if (! self::BOLEH_SETUJUI_SENDIRI && $batch->created_by === Auth::id()) {
                    throw new \RuntimeException('Import tidak boleh di-ACC oleh orang yang meng-importnya.');
                }

                // ACC Jual berdiri sendiri: hanya Harga Jual yang berubah, Harga Beli tidak disentuh
                $rows = $this->barisPerluJual($batch);
                if ($rows->isEmpty()) {
                    throw new \RuntimeException('Tidak ada produk yang perlu diputuskan.');
                }
                $this->pastikanLengkap($rows, $keputusan);
                $peta = $this->produkPerBaris($rows);
                $semua = $batch->rows()->get();
                $petaSemua = $this->produkPerBaris($semua);
                $dilewati = $semua->filter(fn ($r) => empty($petaSemua[$r->id]['produk']))->count();

                foreach ($rows as $r) {
                    $p = Product::lockForUpdate()->find($peta[$r->id]['produk']->id);
                    if (! $p) {
                        continue;
                    }
                    if ($keputusan[$r->id] === 'tolak') {
                        $r->ditolak_jual_pada = now();
                        $r->save();
                        $ditolak++;
                        continue;
                    }

                    // Harga manual (per satuan) dipakai bila diisi; selain itu rumus. Harga paket = satuan x isi.
                    $jualBaru = $r->harga_jual_manual !== null
                        ? round((float) $r->harga_jual_manual * max(1, (int) $p->isi))
                        : Product::hitungHargaJual(
                            (float) $r->harga_2026,
                            $p->jenis,
                            (int) $p->isi,
                            $this->kelompokBarang($r, $p) === PenyesuaianHargaData::GRUP_MODUL,
                            $batch->pengaliModul(),
                            $batch->pengaliLain(),
                            $batch->pembulatan(),
                            $batch->hargaTambahan()
                        );

                    $r->harga_jual_sebelum = $p->harga_jual;
                    $r->harga_jual_baru    = $jualBaru;
                    $r->product_id         = $p->id;
                    $r->diterapkan_pada    = now();
                    $r->save();

                    $p->harga_jual = $jualBaru;
                    // Role diisi di sini (bukan di Item); kosong = Role lama tetap
                    $roleBaru = trim((string) ($peranBaris[$r->id] ?? ''));
                    if ($roleBaru !== '') {
                        $p->role = $roleBaru;
                    }
                    $p->forceFill(['harga_diubah_pada' => now(), 'harga_batch_id' => $batch->id]);
                    if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'belum_acc')) {
                        $p->forceFill(['belum_acc' => false]);   // sudah di-ACC Jual: produk baru resmi masuk Master Produk (Rekap)
                    }
                    $p->save();
                    $jumlah++;
                }

                if ($jumlah === 0 && $ditolak === 0) {
                    throw new \RuntimeException('Tidak ada produk yang bisa diputuskan (belum cocok dengan Master Product).');
                }

                $status = $this->hitungStatus($batch);
                $ubah = [
                    'status'      => $status,
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                ];
                if ($jumlah > 0) {
                    $ubah += [
                        // simpan pengali yang dipakai supaya angka "harga asli" di halaman Jual tetap bisa dilihat
                        'pengali_modul'    => $batch->pengaliModul(),
                        'pengali_lain'     => $batch->pengaliLain(),
                        'published_at'     => now(),
                        'tanggal_acc_jual' => $request->input('tanggal_acc'),
                        'catatan_review'   => $request->input('catatan'),
                    ];
                } elseif ($status === PenyesuaianHargaBatch::DITOLAK) {
                    $ubah['catatan_review'] = $request->filled('catatan') ? $request->input('catatan') : 'Semua produk ditolak di ACC Jual';
                }
                $batch->update($ubah);

                if ($jumlah > 0) {
                    RumusHargaLog::catat($batch->fresh(), 'terapkan', null, $jumlah . ' produk diterapkan');
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->simpanBuktiAcc(PenyesuaianHargaBatch::findOrFail($id), 'jual', $request->file('bukti_acc'));

        $msg = "Keputusan Jual disimpan: <b>{$jumlah}</b> produk di-ACC, <b>{$ditolak}</b> ditolak.";
        $msg .= $jumlah > 0
            ? ' Harga jual yang di-ACC sudah dipublikasikan ke Master Product. Harga beli tidak ikut berubah.'
            : ' Harga jual tidak berubah.';
        if ($dilewati) {
            $msg .= " {$dilewati} item dilewati karena produknya belum ketemu.";
        }

        return back()->with('success', $msg);
    }

    /** Tolak: tidak ada harga di Master Product yang berubah. */
    public function tolak(Request $request, int $id)
    {
        $request->validate(['catatan' => ['required', 'string', 'min:5', 'max:500']], [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
            'catatan.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $batch = PenyesuaianHargaBatch::findOrFail($id);
        if (! $batch->isBelumFinal()) {
            return back()->with('error', 'Import ini sudah diproses.');
        }

        $batch->update([
            'status'         => PenyesuaianHargaBatch::DITOLAK,
            'reviewed_by'    => Auth::id(),
            'reviewed_at'    => now(),
            'catatan_review' => $request->input('catatan'),
        ]);

        $beliMasuk = $batch->rows()->whereNotNull('harga_beli_sebelum')->whereNotNull('disetujui_beli_pada')->exists();
        return back()->with('success', $beliMasuk
            ? 'Ditolak. Harga jual tidak berubah (tetap harga lama). Harga beli yang sudah di-ACC Beli tetap berlaku di Master Product.'
            : 'Ditolak. Harga di Master Product tidak berubah.');
    }

    /** Ubah judul, nomor/tanggal surat, dan tanggal berlaku (info saja; tidak mengubah harga). */
    public function ubahInfo(Request $request, int $id)
    {
        $data = $request->validate([
            'supplier_id'   => ['nullable', 'integer', 'exists:suppliers,id'],
            'judul'         => ['nullable', 'string', 'max:150'],
            'nomor_surat'   => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['nullable', 'date'],
            'berlaku_mulai' => ['required', 'date'],
        ], ['berlaku_mulai.required' => 'Tanggal berlaku wajib diisi.']);

        $batch = PenyesuaianHargaBatch::findOrFail($id);
        $batch->update([
            'supplier_id'   => $data['supplier_id'] ?? $batch->supplier_id,
            'judul'         => filled($data['judul'] ?? null) ? trim($data['judul']) : null,
            'nomor_surat'   => filled($data['nomor_surat'] ?? null) ? trim($data['nomor_surat']) : null,
            'tanggal_surat' => $data['tanggal_surat'] ?? null,
            'berlaku_mulai' => $data['berlaku_mulai'],
        ]);

        return back()->with('success', 'Info perubahan harga diperbarui.');
    }

    /** Hapus import yang masih menunggu / ditolak (beserta berkasnya). Yang sudah dipublikasi tidak bisa dihapus. */
    public function hapus(int $id)
    {
        $batch = PenyesuaianHargaBatch::with('files')->findOrFail($id);
        if ($batch->status === PenyesuaianHargaBatch::DIPUBLIKASI) {
            return back()->with('error', 'Import yang sudah dipublikasikan tidak bisa dihapus.');
        }

        if ($batch->rows()->whereNotNull('harga_beli_sebelum')->whereNotNull('disetujui_beli_pada')->exists()) {
            return back()->with('error', 'Harga beli import ini sudah masuk ke Master Product lewat ACC Beli, jadi tidak bisa dihapus.');
        }

        if ($batch->rows()->whereNotNull('diterapkan_pada')->exists()) {
            return back()->with('error', 'Harga jual import ini sudah masuk ke Master Product lewat ACC Jual, jadi tidak bisa dihapus.');
        }

        DB::transaction(function () use ($batch) {
            foreach ($batch->files as $f) {
                Storage::disk('local')->delete($f->path);
            }
            $batch->files()->delete();
            $batch->rows()->delete();
            $batch->delete();
        });

        return redirect()->route('penyesuaian-harga.index')->with('success', 'Import dihapus. Harga di Master Product tidak berubah.');
    }

    /** Ubah tanggal ACC (manual) dan/atau upload bukti ACC bertanda tangan, untuk tahap yang sudah di-ACC. */
    public function buktiAcc(Request $request, int $id)
    {
        $batch = PenyesuaianHargaBatch::findOrFail($id);

        $request->validate([
            'tahap'       => ['required', 'in:beli,jual'],
            'tanggal_acc' => ['nullable', 'date', 'before_or_equal:today'],
            'bukti_acc'   => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], self::PESAN_ACC);

        $tahap = $request->input('tahap');
        $sudah = $tahap === 'beli' ? (bool) $batch->acc_beli_at : (bool) $batch->published_at;
        if (! $sudah) {
            return back()->with('error', 'Tahap ACC ' . ucfirst($tahap) . ' belum dilakukan.');
        }
        if (! $request->filled('tanggal_acc') && ! $request->hasFile('bukti_acc')) {
            return back()->with('error', 'Isi tanggal ACC atau pilih file bukti ACC.');
        }

        if ($request->filled('tanggal_acc')) {
            $batch->update([$tahap === 'beli' ? 'tanggal_acc_beli' : 'tanggal_acc_jual' => $request->input('tanggal_acc')]);
        }
        $this->simpanBuktiAcc($batch, $tahap, $request->file('bukti_acc'));

        return back()->with('success', 'Data ACC ' . ucfirst($tahap) . ' disimpan.');
    }

    /** Simpan satu bukti ACC per tahap; upload baru menggantikan yang lama. */
    private function simpanBuktiAcc(PenyesuaianHargaBatch $batch, string $tahap, $file): void
    {
        if (! $file) {
            return;
        }
        $jenis = 'bukti_acc_' . $tahap;

        foreach ($batch->files()->where('jenis', $jenis)->get() as $lama) {
            Storage::disk('local')->delete($lama->path);
            $lama->delete();
        }

        $batch->files()->create([
            'jenis'  => $jenis,
            'path'   => $file->store('penyesuaian-harga', 'local'),
            'nama'   => $file->getClientOriginalName(),
            'ukuran' => $file->getSize(),
        ]);
    }

    /** Tambah surat / lampiran / bukti ke import yang sudah ada (tidak mengubah harga, boleh kapan saja). */
    public function tambahLampiran(Request $request, int $id)
    {
        $batch = PenyesuaianHargaBatch::findOrFail($id);

        $request->validate([
            'lampiran'   => ['required', 'array', 'min:1', 'max:10'],
            'lampiran.*' => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ], [
            'lampiran.required' => 'Pilih minimal satu file lampiran.',
            'lampiran.*.mimes'  => 'Lampiran harus berformat PDF, JPG, PNG, Word, atau Excel.',
            'lampiran.*.max'    => 'Setiap lampiran maksimal 10 MB.',
        ]);

        $jumlah = 0;
        foreach ((array) $request->file('lampiran') as $f) {
            $batch->files()->create([
                'jenis'  => 'lampiran',
                'path'   => $f->store('penyesuaian-harga', 'local'),
                'nama'   => $f->getClientOriginalName(),
                'ukuran' => $f->getSize(),
            ]);
            $jumlah++;
        }

        return redirect()->route('penyesuaian-harga.show', $batch->id)->with('success', $jumlah . ' lampiran ditambahkan.');
    }

    /** Tambah data perubahan harga (Modul / Raport / Seragam, dll) ke import yang sudah ada, selama belum di-ACC Beli. */
    public function tambahData(Request $request, int $id, PenyesuaianHargaPdfParser $parser)
    {
        $batch = PenyesuaianHargaBatch::findOrFail($id);
        if (! $batch->isMenunggu()) {
            return back()->with('error', 'Data hanya bisa ditambah selama import belum di-ACC Beli.');
        }

        $request->validate([
            'data'   => ['required', 'array', 'min:1', 'max:10'],
            'data.*' => ['file', 'mimes:pdf,xls,xlsx,csv,txt', 'max:10240'],
        ], [
            'data.required'  => 'Pilih file data perubahan harga (PDF / Excel / CSV).',
            'data.*.mimes'   => 'Data perubahan harus berformat Excel (xls/xlsx), CSV, atau PDF.',
            'data.*.max'     => 'Setiap file maksimal 10 MB.',
        ]);

        $sudahAda = $batch->rows()->get();
        $kunci = fn ($grup, $nama) => $grup . '|' . $this->normal((string) $nama);
        $punya = [];
        $maxNo = [];
        foreach ($sudahAda as $r) {
            $punya[$kunci($r->grup, $r->nama)] = true;
            $maxNo[$r->grup] = max($maxNo[$r->grup] ?? 0, (int) $r->no);
        }

        $baru = [];
        $perbarui = [];
        $dilewati = 0;
        $peringatan = [];
        $berkas = [];
        try {
            foreach ((array) $request->file('data') as $file) {
                if (! $file) {
                    continue;
                }
                $ext = strtolower($file->getClientOriginalExtension());
                $hasil = in_array($ext, ['xls', 'xlsx', 'csv', 'txt'], true)
                    ? $parser->bacaExcel($file->getRealPath(), $ext)
                    : $parser->bacaFile($file->getRealPath());

                if (count($hasil['rows']) === 0) {
                    return back()->with('error', 'Tidak ada baris harga yang terbaca dari file "' . $file->getClientOriginalName() . '". Pastikan ada kolom nama produk, Harga 2024 dan Harga 2026.');
                }

                foreach ($hasil['rows'] as $r) {
                    $g = $this->grupDariTeks($r['bagian'] ?? '') ?? $this->grupDariTeks($r['sheet'] ?? '')
                        ?? $this->grupDariTeks($r['nama']) ?? PenyesuaianHargaData::GRUP_MODUL;
                    $k = $kunci($g, $r['nama']);
                    if (isset($punya[$k])) {
                        // Item sudah ada: perbarui harga bila beda (mis. desimal sebelumnya terpotong), kecuali Harga 2026 sudah dihitung dengan persen
                        $ada = $sudahAda->first(fn ($x) => $kunci($x->grup, $x->nama) === $k);
                        if ($ada && $ada->harga_2026_asli === null && $ada->diterapkan_pada === null
                            && (abs((float) $ada->harga_2024 - (float) $r['harga_2024']) > 0.001
                                || abs((float) $ada->harga_2026 - (float) $r['harga_2026']) > 0.001)) {
                            $perbarui[$ada->id] = ['harga_2024' => $r['harga_2024'], 'harga_2026' => $r['harga_2026']];
                        } else {
                            $dilewati++;
                        }
                        continue;
                    }
                    $punya[$k] = true;
                    $maxNo[$g] = ($maxNo[$g] ?? 0) + 1;
                    $baru[] = [
                        'grup' => $g, 'no' => $maxNo[$g], 'nama' => $r['nama'],
                        'harga_2024' => $r['harga_2024'], 'harga_2026' => $r['harga_2026'],
                    ];
                }
                foreach ($hasil['peringatan'] as $w) {
                    $peringatan[] = $w;
                }
                $berkas[] = $file;
            }
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::transaction(function () use ($batch, $baru, $berkas, $perbarui) {
            foreach ($perbarui as $rid => $h) {
                $batch->rows()->whereKey($rid)->update($h);
            }
            foreach ($berkas as $f) {
                $batch->files()->create([
                    'jenis'  => 'data',
                    'path'   => $f->store('penyesuaian-harga', 'local'),
                    'nama'   => $f->getClientOriginalName(),
                    'ukuran' => $f->getSize(),
                ]);
            }
            $dibuat = collect();
            foreach ($baru as $r) {
                $dibuat->push($batch->rows()->create($r));
            }
            foreach ($this->produkPerBaris($dibuat) as $rowId => $info) {
                if ($info['produk']) {
                    PenyesuaianHarga::whereKey($rowId)->update(['product_id' => $info['produk']->id]);
                }
            }
        });

        $pesan = 'Data ditambahkan: <b>' . count($baru) . '</b> item baru'
            . ($perbarui ? ', <b>' . count($perbarui) . '</b> item diperbarui harganya' : '')
            . ($dilewati ? " ({$dilewati} item sama, dilewati)" : '') . '.';
        if ($peringatan) {
            $pesan .= '<br>Perhatian: ' . e(implode(' ', array_slice($peringatan, 0, 5)));
        }

        return redirect()->route('penyesuaian-harga.show', $batch->id)->with('success', $pesan);
    }

    /** Hapus baris item yang salah terbaca: semua yang produknya belum ketemu, atau berdasarkan rentang nomor. Hanya sebelum ACC Beli. */
    public function hapusBaris(Request $request, int $id)
    {
        $batch = PenyesuaianHargaBatch::findOrFail($id);
        if (! $batch->isMenunggu()) {
            return back()->with('error', 'Baris hanya bisa dihapus selama import belum di-ACC Beli.');
        }

        $request->validate([
            'mode'   => ['required', 'in:belum_ketemu,rentang'],
            'dari'   => ['nullable', 'integer', 'min:1'],
            'sampai' => ['nullable', 'integer', 'min:1'],
        ]);

        $rows = $batch->rows()->whereNull('diterapkan_pada')->whereNull('disetujui_beli_pada')->get();

        if ($request->input('mode') === 'rentang') {
            $dari = (int) $request->input('dari');
            $sampai = (int) $request->input('sampai');
            if ($dari < 1 || $sampai < $dari) {
                return back()->with('error', 'Isi rentang nomor dengan benar (dari ... sampai ...).');
            }
            $hapus = $rows->filter(fn ($r) => (int) $r->no >= $dari && (int) $r->no <= $sampai);
        } else {
            $peta = $this->produkPerBaris($rows);
            $hapus = $rows->filter(fn ($r) => empty($peta[$r->id]['produk']));
        }

        if ($hapus->isEmpty()) {
            return back()->with('error', 'Tidak ada baris yang cocok untuk dihapus.');
        }

        DB::transaction(function () use ($hapus) {
            foreach ($hapus as $r) {
                $r->delete();
            }
        });

        return back()->with('success', 'Dihapus: <b>' . $hapus->count() . '</b> baris dari daftar item.');
    }

    /** Hapus satu lampiran (hanya jenis lampiran dan hanya selama menunggu ACC). */
    public function hapusLampiran(int $id, int $fileId)
    {
        $batch = PenyesuaianHargaBatch::findOrFail($id);
        $f     = PenyesuaianHargaFile::where('batch_id', $id)->whereIn('jenis', ['lampiran', 'data'])->findOrFail($fileId);

        if (! $batch->isBelumFinal()) {
            return back()->with('error', 'Lampiran tidak bisa dihapus karena import ini sudah diproses.');
        }

        Storage::disk('local')->delete($f->path);
        $f->delete();

        return back()->with('success', 'Berkas dihapus.');
    }

    /** Lihat berkas asli (surat / PDF data), file privat. */
    public function berkas(int $id, int $fileId)
    {
        $f = PenyesuaianHargaFile::where('batch_id', $id)->findOrFail($fileId);
        abort_unless(Storage::disk('local')->exists($f->path), 404, 'File tidak ditemukan.');

        return Storage::disk('local')->response($f->path, $f->nama, [], 'inline');
    }

    // ------------------------------------------------------------------

    /** Kelompok yang benar untuk satu baris: barang seragam/tas yang tersimpan sebagai "Modul & Raport" dipindahkan. */
    private function kelompokBarang(PenyesuaianHarga $r, ?Product $p): string
    {
        if ($r->grup !== PenyesuaianHargaData::GRUP_MODUL) {
            return (string) $r->grup;
        }

        $nama = (string) $r->nama;
        // "koas" = salah ketik "kaos" yang ada di dokumen
        $namaSeragam = preg_match('/\b(kaos|koas|jersey|seragam|rompi|jaket|topi|tas|kpk)\b|bag\b/i', $nama);
        $jenis = trim((string) ($p->jenis ?? ''));
        $bukanModul = $jenis !== '' && ! Product::adalahModul($jenis) && stripos($nama, 'raport') === false;

        return $namaSeragam || $bukanModul ? PenyesuaianHargaData::GRUP_SERAGAM : PenyesuaianHargaData::GRUP_MODUL;
    }

    /** Tebak kelompok dari teks judul bagian / nama sheet; null bila tidak jelas. */
    private function grupDariTeks(string $teks): ?string
    {
        if (preg_match('/seragam|\bkpk\b|\btas\b/i', $teks)) {
            return PenyesuaianHargaData::GRUP_SERAGAM;
        }
        if (preg_match('/modul|raport/i', $teks)) {
            return PenyesuaianHargaData::GRUP_MODUL;
        }

        return null;
    }

    /** Batch yang ditampilkan: pilihan ?batch=, kalau tidak ada pakai yang terbaru, kalau belum ada pakai data bawaan. */
    private function pilihBatch(Request $request): ?PenyesuaianHargaBatch
    {
        if ($request->filled('batch')) {
            return PenyesuaianHargaBatch::with(['files', 'creator', 'reviewer'])->findOrFail((int) $request->get('batch'));
        }

        return PenyesuaianHargaBatch::with(['files', 'creator', 'reviewer'])->orderByDesc('id')->first();
    }

    /** Baris + produk + status + harga jual otomatis untuk satu batch (atau data bawaan bila belum ada import). */
    private function dataTampilan(Request $request, ?PenyesuaianHargaBatch $batch): array
    {
        $q = PenyesuaianHarga::with('product')->orderBy('grup')->orderBy('no');

        // Belum ada import = tabel kosong (tidak ada data bawaan)
        $batch ? $q->where('batch_id', $batch->id) : $q->whereRaw('1 = 0');

        if ($request->filled('cari')) {
            $q->where('nama', 'like', '%' . $request->get('cari') . '%');
        }

        $rows = $q->get();

        $peta   = $this->produkPerBaris($rows, true);
        $produk = [];
        $saran  = [];
        $otomatis = [];
        $ganda  = [];
        foreach ($peta as $id => $info) {
            if ($info['produk']) {
                $produk[$id] = $info['produk'];
            }
            if ($info['otomatis']) {
                $otomatis[$id] = true;
            }
            if (! empty($info['saran'])) {
                $saran[$id] = $info['saran'];
            }
            if ($info['ganda']) {
                $ganda[$id] = $info['ganda'];
            }
        }

        // Betulkan kelompok yang salah saat import (mis. Kaos/Jersey tersimpan sebagai Modul). Hanya untuk tampilan & PDF.
        foreach ($rows as $r) {
            $r->grup = $this->kelompokBarang($r, $produk[$r->id] ?? null);
        }
        if ($request->filled('grup')) {
            $rows = $rows->filter(fn ($r) => $r->grup === $request->get('grup'));
        }
        $rows = $rows->sortBy([['grup', 'asc'], ['no', 'asc']])->values();

        $status = [];
        $jual   = [];
        $sudah26 = [];
        foreach ($rows as $r) {
            $p = $produk[$r->id] ?? null;
            $status[$r->id] = $this->statusVs2024($r, $p);
            $jual[$r->id]   = $this->infoHargaJual($r, $p, $batch);
            $sudah26[$r->id] = $this->sudahMengikuti2026($r, $p);
        }

        // Filter kelompok (halaman Jual): "modul" = hanya produk Modul, "lainnya" = selain Modul (Raport, Seragam, dll)
        if (in_array($request->get('kelompok'), ['modul', 'lainnya'], true)) {
            $mau = $request->get('kelompok') === 'modul';
            $rows = $rows->filter(fn ($r) => (bool) ($jual[$r->id]['modul'] ?? false) === $mau)->values();
        }

        // Ringkasan selisih harga jual (Jual Bulat - Jual Lama 2024, per satuan), dihitung dari baris yang tampil sebelum filter selisih
        $selisihBaris = function ($r) use ($jual) {
            $lama = $jual[$r->id]['lama_satuan'] ?? null;
            $baru = $jual[$r->id]['baru_satuan'] ?? null;

            return ($lama !== null && $baru !== null) ? (float) $baru - (float) $lama : null;
        };
        $ringkasSelisih = ['naik' => 0, 'total_naik' => 0.0, 'turun' => 0, 'total_turun' => 0.0, 'sama' => 0];
        $jumlahPct = ['naik' => 0.0, 'turun' => 0.0, 'semua' => 0.0, 'n_semua' => 0];
        foreach ($rows as $r) {
            $d = $selisihBaris($r);
            if ($d === null) {
                continue;
            }
            $lamaR = $jual[$r->id]['lama_satuan'] ?? null;
            if ($lamaR !== null && (float) $lamaR > 0) {
                $pct = $d / (float) $lamaR * 100;
                $jumlahPct['semua'] += $pct;
                $jumlahPct['n_semua']++;
                if ($d > 0) {
                    $jumlahPct['naik'] += $pct;
                } elseif ($d < 0) {
                    $jumlahPct['turun'] += $pct;
                }
            }
            if ($d > 0) {
                $ringkasSelisih['naik']++;
                $ringkasSelisih['total_naik'] += $d;
            } elseif ($d < 0) {
                $ringkasSelisih['turun']++;
                $ringkasSelisih['total_turun'] += $d;
            } else {
                $ringkasSelisih['sama']++;
            }
        }
        $ringkasSelisih['bersih'] = $ringkasSelisih['total_naik'] + $ringkasSelisih['total_turun'];
        // Rata-rata persentase (kenaikan, penurunan, seluruh produk) berdasarkan harga jual lama 2024
        $ringkasSelisih['rata_naik_pct']  = $ringkasSelisih['naik'] > 0 ? $jumlahPct['naik'] / $ringkasSelisih['naik'] : null;
        $ringkasSelisih['rata_turun_pct'] = $ringkasSelisih['turun'] > 0 ? $jumlahPct['turun'] / $ringkasSelisih['turun'] : null;
        $ringkasSelisih['rata_semua_pct'] = $jumlahPct['n_semua'] > 0 ? $jumlahPct['semua'] / $jumlahPct['n_semua'] : null;

        if (in_array($request->get('selisih'), ['naik', 'turun'], true)) {
            $naik = $request->get('selisih') === 'naik';
            $rows = $rows->filter(function ($r) use ($selisihBaris, $naik) {
                $d = $selisihBaris($r);

                return $d !== null && ($naik ? $d > 0 : $d < 0);
            })->values();
        }

        if ($request->filled('status')) {
            $s = $request->get('status');
            $rows = $rows->filter(fn ($r) => $status[$r->id] === $s)->values();
        }
        if ($request->filled('kesesuaian')) {
            $sesuai = $request->get('kesesuaian') === 'sesuai';
            $rows = $rows->filter(fn ($r) => in_array($status[$r->id], ['sama_beli', 'sama_jual'], true) === $sesuai)->values();
        }

        $ringkas = [
            'total'       => $rows->count(),
            'sama'        => $rows->filter(fn ($r) => in_array($status[$r->id], ['sama_beli', 'sama_jual'], true))->count(),
            'beda'        => $rows->filter(fn ($r) => $status[$r->id] === 'beda')->count(),
            'belum_cocok' => $rows->filter(fn ($r) => $status[$r->id] === 'belum_cocok')->count(),
        ];

        $grupList = [PenyesuaianHargaData::GRUP_MODUL, PenyesuaianHargaData::GRUP_SERAGAM];

        $ketHarga = $this->ketHarga($rows, $produk, $sudah26, $batch);

        return compact('rows', 'produk', 'saran', 'otomatis', 'ganda', 'status', 'jual', 'sudah26', 'ringkas', 'ringkasSelisih', 'grupList', 'ketHarga');
    }

    /**
     * Harga jual otomatis untuk satu baris: sebelum dipublikasi dihitung dari harga 2026,
     * sesudah dipublikasi memakai angka yang tersimpan saat ACC.
     */
    private function infoHargaJual(PenyesuaianHarga $r, ?Product $p, ?PenyesuaianHargaBatch $batch = null): array
    {
        if (! $p) {
            return ['sekarang' => null, 'baru' => null, 'pengali' => null, 'isi' => 1, 'beli_lama' => null, 'lama_satuan' => null, 'baru_satuan' => null, 'asli_satuan' => null, 'rumus_satuan' => null];
        }

        $isi = max(1, (int) $p->isi);
        $modul = $r->grup === PenyesuaianHargaData::GRUP_MODUL;
        $pm = $batch?->pengaliModul();
        $pl = $batch?->pengaliLain();
        $pb = $batch?->pembulatan();
        $ht = $batch?->hargaTambahan() ?? 0;

        // Tampilan halaman Jual: per SATUAN (tanpa dikali isi). Harga paket dihitung saat ACC dan tersimpan di Master Product.
        $jualLamaPaket = $r->diterapkan_pada ? $r->harga_jual_sebelum : $p->harga_jual;
        $beliLama      = $r->hargaBeliLama($p);

        return [
            'beli_lama'   => $beliLama !== null ? (float) $beliLama : null,
            'lama_satuan' => $jualLamaPaket !== null ? round((float) $jualLamaPaket / $isi) : null,
            // harga manual (per satuan) menggantikan rumus bila diisi
            'manual'      => $r->harga_jual_manual !== null,
            'rumus_satuan' => Product::hitungHargaJual((float) $r->harga_2026, $p->jenis, 1, $modul, $pm, $pl, $pb, $ht),
            'baru_satuan' => $r->harga_jual_manual !== null
                ? (float) $r->harga_jual_manual
                : Product::hitungHargaJual((float) $r->harga_2026, $p->jenis, 1, $modul, $pm, $pl, $pb, $ht),
            'asli_satuan' => Product::hargaJualAsli((float) $r->harga_2026, $p->jenis, $modul, $pm, $pl),
            // harga jual lama: sebelum diubah oleh publikasi (kalau sudah dipublikasi) atau yang berlaku sekarang
            'sekarang' => ($r->diterapkan_pada ? $r->harga_jual_sebelum : $p->harga_jual) !== null
                ? (float) ($r->diterapkan_pada ? $r->harga_jual_sebelum : $p->harga_jual)
                : null,
            'baru'     => $r->diterapkan_pada && $r->harga_jual_baru !== null
                ? (float) $r->harga_jual_baru
                : ($r->harga_jual_manual !== null
                    ? round((float) $r->harga_jual_manual * $isi)
                    : Product::hitungHargaJual((float) $r->harga_2026, $p->jenis, $isi, $modul, $pm, $pl, $pb, $ht)),
            'pengali'  => Product::pengaliJual($p->jenis, $modul, $pm, $pl),
            'modul'    => Product::adalahModul($p->jenis, $modul),
            'isi'      => $isi,
        ];
    }

    /**
     * Produk efektif per baris: pemetaan tersimpan, kalau belum ada pakai pencocokan nama otomatis.
     * @return array<int, array{produk: ?Product, otomatis: bool, ganda: int}>
     */
    private function produkPerBaris($rows, bool $denganSaran = false): array
    {
        $kandidat = $this->kandidatProduk();
        $hasil = [];

        foreach ($rows as $r) {
            $info = ['produk' => null, 'otomatis' => false, 'ganda' => 0, 'saran' => []];

            if ($r->product_id && ($p = $r->product ?? Product::find($r->product_id))) {
                $info['produk'] = $p;
            } else {
                $hit = $this->cariKandidat($r->nama, $kandidat);
                if ($hit->count() === 1) {
                    $info['produk'] = $hit->first();
                    $info['otomatis'] = true;
                } elseif ($hit->count() > 1) {
                    // Nama kembar: utamakan Jenis "Reguler" jika hanya satu yang cocok
                    $reg = $hit->filter(fn ($p) => str_contains(strtolower((string) $p->jenis), 'reguler'));
                    if ($reg->count() === 1) {
                        $info['produk'] = $reg->first();
                        $info['otomatis'] = true;
                    } else {
                        $info['ganda'] = $hit->count();
                    }
                }
            }

            // Belum ketemu: tawarkan produk yang namanya mirip (hanya saran, tidak pernah dipakai otomatis)
            if ($denganSaran && ! $info['produk'] && ! $info['ganda']) {
                $info['saran'] = $this->saranProduk((string) $r->nama, $kandidat);
            }

            $hasil[$r->id] = $info;
        }

        return $hasil;
    }

    /** Harga Beli produk di Master sudah sama dengan harga 2026 (belum diubah oleh ACC ini): tidak perlu masuk bulk. */
    private function sudahMengikuti2026(PenyesuaianHarga $r, ?Product $p): bool
    {
        return $p
            && ! $r->beliSudahMasuk()
            && $p->harga_beli !== null
            && round((float) $p->harga_beli) === round((float) $r->harga_2026);
    }

    /** Bandingkan harga aplikasi dengan harga PDF 2024 (harga beli dulu, lalu harga jual). */
    private function statusVs2024(PenyesuaianHarga $r, ?Product $p): string
    {
        if (! $p) {
            return 'belum_cocok';
        }
        $h24 = round((float) $r->harga_2024);

        // Setelah dipublikasi, bandingkan dengan harga aplikasi SEBELUM diubah (supaya hasil perbandingan tetap terbaca)
        $beli = $r->hargaBeliLama($p);
        $jual = $r->diterapkan_pada ? $r->harga_jual_sebelum : $p->harga_jual;

        if ($beli !== null && round((float) $beli) === $h24) {
            return 'sama_beli';
        }
        if ($jual !== null && round((float) $jual) === $h24) {
            return 'sama_jual';
        }

        return 'beda';
    }

    private function kandidatProduk()
    {
        return Product::all()->map(function ($p) {
            $p->norm = $this->normal($p->name);
            // tanpa kata "modul"
            $p->norm_tm = $this->normal(preg_replace('/\bmodul\b/i', ' ', (string) $p->name));
            // tanpa kata "modul" dan tanpa isi kurung: "Mewarnai 4 (Buah)" -> "mewarnai4"
            $p->norm_tk = $this->normal(preg_replace('/\bmodul\b/i', ' ', preg_replace('/\(.*?\)/', ' ', (string) $p->name)));
            return $p;
        });
    }

    /**
     * Cari produk yang namanya sama persis setelah dinormalkan (kata biMBA/AIUEO/Seragam diabaikan,
     * jadi "Kaos Seragam Anak S" = "Kaos Anak S"). Nama PDF dengan kurung, mis.
     * "KPK (Kotak Permainan Kata)", dicoba utuh, tanpa kurung, dan isi kurung.
     * Mengembalikan semua produk yang cocok pada varian pertama yang ada hasilnya.
     */
    private function cariKandidat(string $namaPdf, $kandidat)
    {
        // Alias lewat Label (SKU) untuk nama yang beda jauh antara PDF dan aplikasi
        $label = PenyesuaianHargaData::ALIAS_LABEL[$namaPdf] ?? null;
        if ($label) {
            $hit = $kandidat->filter(fn ($p) => strcasecmp((string) $p->label, $label) === 0)->values();
            if ($hit->isNotEmpty()) {
                return $hit;
            }
        }

        $varian = [$namaPdf, trim(preg_replace('/\(.*?\)/', '', $namaPdf))];
        if (preg_match('/\((.*?)\)/', $namaPdf, $m)) {
            $varian[] = $m[1];
        }

        foreach (array_unique($varian) as $v) {
            $norm = $this->normal($v);
            if ($norm === '') {
                continue;
            }
            $hit = $kandidat->where('norm', $norm)->values();
            if ($hit->isNotEmpty()) {
                return $hit;
            }
        }

        // Cadangan 1: abaikan kata "modul" ("Modul Lembar Mengarang" = "Lembar mengarang")
        // Cadangan 2: abaikan juga isi kurung di nama aplikasi ("Modul Mewarnai 4" = "Mewarnai 4 (Buah)")
        foreach (['norm_tm', 'norm_tk'] as $kolom) {
            foreach (array_unique($varian) as $v) {
                $norm = $this->normal(preg_replace('/\bmodul\b/i', ' ', $v));
                if ($norm === '') {
                    continue;
                }
                $hit = $kandidat->where($kolom, $norm)->values();
                if ($hit->isNotEmpty()) {
                    return $hit;
                }
            }
        }

        return collect();
    }

    /**
     * Produk yang namanya mirip (salah ketik / singkatan beda) untuk baris yang belum ketemu.
     * Skor = kemiripan nama setelah dinormalkan; angka/kode yang beda (mis. A5 vs A7, K-4A vs K-4B) mengurangi skor.
     * @return array<int, array{id:int,name:string,label:?string,skor:int}>
     */
    private function saranProduk(string $namaPdf, $kandidat, int $maks = 3): array
    {
        $a = $this->normal($namaPdf);
        if (strlen($a) < 4) {
            return [];
        }
        $a = substr($a, 0, 200);
        $angkaA = preg_replace('/[^0-9]+/', '', $a);
        $hasil = [];

        foreach ($kandidat as $p) {
            $b = substr((string) $p->norm, 0, 200);
            if ($b === '') {
                continue;
            }
            $maxLen = max(strlen($a), strlen($b));
            if (abs(strlen($a) - strlen($b)) > $maxLen * 0.35) {
                continue;
            }
            $skor = 1 - levenshtein($a, $b) / $maxLen;
            if ($angkaA !== preg_replace('/[^0-9]+/', '', $b)) {
                $skor -= 0.15;
            }
            if ($skor >= 0.7) {
                $hasil[] = ['id' => (int) $p->id, 'name' => (string) $p->name, 'label' => $p->label, 'skor' => (int) round($skor * 100)];
            }
        }

        usort($hasil, fn ($x, $y) => $y['skor'] <=> $x['skor']);

        return array_slice($hasil, 0, $maks);
    }

    private function normal(?string $s): string
    {
        $s = strtolower((string) $s);
        // singkatan/bentuk jamak yang sering beda antara dokumen supplier dan Master: "Lvl" = "Level", "Cards" = "Card"
        $s = preg_replace(['/\blvl\b/', '/\bcards\b/'], ['level', 'card'], $s);
        $s = preg_replace('/\b(bimba|aiueo|seragam)\b/', ' ', $s);

        return preg_replace('/[^a-z0-9]+/', '', $s);
    }
}
