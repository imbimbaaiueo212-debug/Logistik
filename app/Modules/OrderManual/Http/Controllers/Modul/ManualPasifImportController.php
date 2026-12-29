<?php

namespace App\Modules\OrderManual\Http\Controllers\Modul;

use App\Http\Controllers\Controller;
use App\Modules\Import\Models\BimbashopOrder;
use App\Modules\Master\Models\Product;
use App\Modules\OrderManual\Models\ManualModulOrder;
use App\Modules\OrderManual\Models\ManualPasifImport;
use App\Modules\OrderManual\Services\PasifExcelParser;
use App\Modules\OrderManual\Services\PasifUnitMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Import Memo Pasif: unit pasif memesan lewat Excel (tanpa Kasdana). Dua file diimport bersamaan, hasilnya SATU order per unit:
 *   - PEMESANAN PASIF (Modul)        : sumber barang dan qty (semua kode, termasuk kaos/ATK)
 *   - PEMESANAN KAOS DAN ATK (opsional): hanya menambah "siapa yang memesan" (nama murid + NIM) pada baris kaos/ATK
 * Nama unit di Excel dicocokkan ke akun biMBA Shop (Billing First = nama unit, Billing Last = No Cab).
 * ID Pesanan (biMBA Shop) diisi belakangan lewat "Cocokkan Order Shop" setelah order Shop diimport.
 */
class ManualPasifImportController extends Controller
{
    // ------------------------------------------------------------------ halaman awal
    public function index(Request $request)
    {
        $riwayat = ManualPasifImport::orderByDesc('id')->limit(40)->get();

        $belumCocok = ManualModulOrder::whereNotNull('jenis_pasif')
            ->where(fn ($q) => $q->whereNull('order_id')->orWhere('order_id', ''))
            ->distinct('manual_id')->count('manual_id');

        // daftar order Pasif (satu baris per unit / memo), default: import terbaru
        $importId = (int) $request->input('import', $riwayat->first()->id ?? 0);
        $cari = trim((string) $request->input('cari', ''));
        $statusId = (string) $request->input('id_shop', '');

        $q = ManualModulOrder::whereNotNull('jenis_pasif');
        if ($importId) {
            $q->where('import_id', $importId);
        }
        if ($cari !== '') {
            $q->where(function ($w) use ($cari) {
                $w->where('customer_name', 'like', "%{$cari}%")->orWhere('manual_id', 'like', "%{$cari}%")
                  ->orWhere('order_id', 'like', "%{$cari}%")->orWhere('billing_last_name', 'like', "%{$cari}%");
            });
        }
        if ($statusId === 'sudah') {
            $q->whereNotNull('order_id')->where('order_id', '!=', '');
        } elseif ($statusId === 'belum') {
            $q->where(fn ($w) => $w->whereNull('order_id')->orWhere('order_id', ''));
        }
        $memo = $q->orderBy('customer_name')->orderBy('id')->get()->groupBy('manual_id');

        return view('ordermanual::order-manual.modul.import-pasif', [
            'mode' => 'index', 'riwayat' => $riwayat, 'belumCocok' => $belumCocok,
            'memo' => $memo, 'importId' => $importId, 'cari' => $cari, 'statusId' => $statusId,
        ]);
    }

    // ------------------------------------------------------------------ upload
    public function upload(Request $request)
    {
        $request->validate([
            'file_modul' => ['required', 'file', 'mimes:xlsx,xls', 'max:30720'],
            'file_kaos'  => ['nullable', 'file', 'mimes:xlsx,xls', 'max:30720'],
        ], [
            'file_modul.required' => 'File PEMESANAN PASIF (Modul) wajib diupload.',
            '*.mimes'             => 'File harus berformat Excel (.xlsx / .xls).',
        ]);

        $simpan = function ($f) {
            $token = (string) Str::uuid() . '.' . strtolower($f->getClientOriginalExtension() ?: 'xlsx');
            Storage::disk('local')->putFileAs('pasif-import/tmp', $f, $token);
            session(['pasif_nama_' . $token => $f->getClientOriginalName()]);

            return $token;
        };

        $param = ['token' => $simpan($request->file('file_modul'))];
        if ($request->hasFile('file_kaos')) {
            $param['tokenk'] = $simpan($request->file('file_kaos'));
        }

        return redirect()->route('order-manual-modul.import-pasif.pratinjau', $param);
    }

    // ------------------------------------------------------------------ pratinjau
    public function pratinjau(Request $request)
    {
        [$path, $token] = $this->berkasSementara($request, 'token');
        $pathK = $tokenK = null;
        if ($request->filled('tokenk')) {
            [$pathK, $tokenK] = $this->berkasSementara($request, 'tokenk');
        }

        try {
            $sheetsM = PasifExcelParser::daftarSheet($path);
            $sheetsK = $pathK ? PasifExcelParser::daftarSheet($pathK) : [];
        } catch (\Throwable $e) {
            return redirect()->route('order-manual-modul.import-pasif')->with('error', 'File Excel tidak bisa dibaca: ' . $e->getMessage());
        }

        $sheet = (string) $request->input('sheet', '');
        $sheetK = (string) $request->input('sheetk', '');
        if ($sheet === '' && count($sheetsM) === 1) {
            $sheet = $sheetsM[0]['nama'];
        }
        if ($pathK && $sheetK === '' && count($sheetsK) === 1) {
            $sheetK = $sheetsK[0]['nama'];
        }
        if ($sheet === '' || ($pathK && $sheetK === '')) {
            return view('ordermanual::order-manual.modul.import-pasif', [
                'mode' => 'sheet', 'token' => $token, 'tokenk' => $tokenK,
                'sheets' => $sheetsM, 'sheetsK' => $sheetsK, 'sheet' => $sheet, 'sheetK' => $sheetK,
                'namaFile' => session('pasif_nama_' . $token), 'namaFileK' => $tokenK ? session('pasif_nama_' . $tokenK) : null,
            ]);
        }

        try {
            $data = PasifExcelParser::modulDariBaris(PasifExcelParser::bacaSheet($path, $sheet));
            $kaos = $pathK ? PasifExcelParser::kaosDariBaris(PasifExcelParser::bacaSheet($pathK, $sheetK)) : null;
        } catch (\RuntimeException $e) {
            return redirect()->route('order-manual-modul.import-pasif')->with('error', $e->getMessage());
        }

        $tautan = $this->tautkanPemesan($data['units'], $kaos);

        $matcher = new PasifUnitMatcher();
        $produk = $this->petaProduk($data['units']);

        $baris = [];
        $ringkas = ['exact' => 0, 'alias' => 0, 'mirip' => 0, 'pilih' => 0, 'tidak' => 0];
        foreach ($data['units'] as $unit => $items) {
            $m = $matcher->cocokkan($unit);
            $ringkas[$m['status']]++;
            $asing = [];
            foreach ($items as $it) {
                if (! isset($produk[strtoupper($it['kode'])])) {
                    $asing[] = $it['kode'];
                }
            }
            $baris[] = [
                'key' => md5($unit), 'nama' => $unit, 'match' => $m,
                'jumlah_baris' => count($items), 'jumlah_qty' => array_sum(array_column($items, 'qty')),
                'asing' => array_values(array_unique($asing)),
                'murid' => $tautan['jumlah_murid'][$unit] ?? 0,
                'selisih' => $tautan['selisih'][$unit] ?? [],
            ];
        }

        $sudah = ManualPasifImport::where('jenis', ManualPasifImport::MODUL)->where('periode', $data['periode'])->where('sheet', $sheet)->first();

        return view('ordermanual::order-manual.modul.import-pasif', [
            'mode' => 'pratinjau', 'token' => $token, 'tokenk' => $tokenK, 'sheet' => $sheet, 'sheetK' => $sheetK,
            'periode' => $data['periode'], 'periodeK' => $kaos['periode'] ?? null,
            'baris' => $baris, 'ringkas' => $ringkas, 'sudah' => $sudah,
            'namaFile' => session('pasif_nama_' . $token), 'namaFileK' => $tokenK ? session('pasif_nama_' . $tokenK) : null,
            'totalBarisExcel' => $data['baris'], 'kaosAda' => (bool) $kaos,
            'unitKaosTanpaModul' => $tautan['tanpa_unit'],
        ]);
    }

    // ------------------------------------------------------------------ simpan
    public function simpan(Request $request)
    {
        [$path, $token] = $this->berkasSementara($request, 'token');
        $pathK = $tokenK = null;
        if ($request->filled('tokenk')) {
            [$pathK, $tokenK] = $this->berkasSementara($request, 'tokenk');
        }
        $sheet = (string) $request->input('sheet', '');
        $sheetK = (string) $request->input('sheetk', '');
        $pilih = (array) $request->input('pilih', []);

        try {
            $data = PasifExcelParser::modulDariBaris(PasifExcelParser::bacaSheet($path, $sheet));
            $kaos = $pathK ? PasifExcelParser::kaosDariBaris(PasifExcelParser::bacaSheet($pathK, $sheetK)) : null;
        } catch (\RuntimeException $e) {
            return redirect()->route('order-manual-modul.import-pasif')->with('error', $e->getMessage());
        }

        if (ManualPasifImport::where('jenis', ManualPasifImport::MODUL)->where('periode', $data['periode'])->where('sheet', $sheet)->exists()) {
            return back()->with('error', 'Periode "' . $data['periode'] . '" sudah pernah diimport. Hapus import lamanya dulu di Riwayat bila ingin mengulang.');
        }

        $tautan = $this->tautkanPemesan($data['units'], $kaos);
        $matcher = new PasifUnitMatcher();
        $produk = $this->petaProduk($data['units']);
        $namaFile = session('pasif_nama_' . $token) ?: basename($path);
        $namaFileK = $tokenK ? (session('pasif_nama_' . $tokenK) ?: basename($pathK)) : null;

        $dibuat = []; $dilewati = []; $tanpaPilihan = []; $kodeAsing = [];
        $jumlahRow = 0; $jumlahMurid = 0;

        DB::beginTransaction();
        try {
            $imp = ManualPasifImport::create([
                'jenis' => ManualPasifImport::MODUL, 'periode' => $data['periode'], 'sheet' => $sheet, 'nama_file' => $namaFile,
                'created_by' => Auth::id(),
            ]);

            foreach ($data['units'] as $unit => $items) {
                $kunci = (string) ($pilih[md5($unit)] ?? '');
                $akun = $kunci !== '' ? $matcher->cariKunci($kunci) : null;
                if (! $akun) {
                    $tanpaPilihan[] = $unit;
                    continue;
                }

                $rows = [];
                foreach ($items as $it) {
                    $p = $produk[strtoupper($it['kode'])] ?? null;
                    if (! $p) {
                        $kodeAsing[$it['kode']] = true;
                        continue;
                    }
                    $rows[] = [$p, $it];
                }
                if (! $rows) {
                    $dilewati[] = $unit;
                    continue;
                }

                $manualId = $this->manualIdBaru();
                $sekarang = now();
                foreach ($rows as [$p, $it]) {
                    // Qty = jumlah SET; harga jual di master per PAKET (isi). Harga = harga per set x set.
                    $harga = round((float) ($p->harga_jual ?? 0) / max(1, (int) ($p->isi ?? 1)) * $it['qty'], 2);
                    $pemesan = $tautan['pemesan'][$unit][strtoupper($it['kode'])] ?? [];
                    $row = [
                        'manual_id'          => $manualId,
                        'order_id'           => null,
                        'order_date'         => $sekarang,
                        'customer_name'      => $akun['first'],
                        'billing_first_name' => $akun['first'],
                        'billing_last_name'  => $akun['last'],
                        'product_sku'        => trim((string) ($p->label ?: $p->sku ?: $p->kode)),
                        'product_name'       => $p->name,
                        'qty'                => $it['qty'],
                        'price'              => $harga,
                        'payment_method'     => 'manual',
                        'status'             => 'pending',
                        'status_kirim'       => 'Dikirim',
                        'shipping_address_1' => $akun['alamat'] ?: null,
                        'shipping_city'      => $akun['kota'] ?: null,
                        'phone'              => $akun['telp'] ? substr($akun['telp'], 0, 30) : null,
                        'catatan'            => '[PASIF] ' . $data['periode'] . ($it['ket'] !== '' ? ' | ' . $it['ket'] : ''),
                        'notes'              => $pemesan ? 'Pemesan: ' . $this->teksPemesan($pemesan) : null,
                        'is_processed'       => false,
                        'jenis_pasif'        => 'pasif',
                        'import_id'          => $imp->id,
                    ];
                    if (Schema::hasColumn('manual_modul_orders', 'total')) {
                        $row['total'] = $harga;
                    }
                    if (Schema::hasColumn('manual_modul_orders', 'product_id')) {
                        $row['product_id'] = $p->id;
                    }
                    ManualModulOrder::create($row);
                    $jumlahRow++;
                }
                $dibuat[$unit] = $manualId;

                // rincian murid (nama + NIM) untuk unit ini
                foreach ($tautan['detail'][$unit] ?? [] as $d) {
                    DB::table('manual_pasif_kaos_detail')->insert([
                        'import_id' => $imp->id, 'manual_id' => $manualId, 'nama_unit' => $akun['first'],
                        'no_kw' => $d['no_kw'], 'tgl_bayar' => $d['tgl_bayar'], 'nim' => $d['nim'],
                        'nama_murid' => $d['nama_murid'], 'rincian' => json_encode($d['rincian']),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $jumlahMurid++;
                }

                // ingat pilihan: nama Excel -> unit Shop
                $norm = PasifUnitMatcher::norm($unit);
                if ($norm !== '' && $norm !== PasifUnitMatcher::norm($akun['first'])) {
                    DB::table('manual_pasif_alias')->updateOrInsert(
                        ['nama_norm' => $norm],
                        ['nama_excel' => $unit, 'billing_first_name' => $akun['first'], 'billing_last_name' => $akun['last'],
                         'updated_at' => now(), 'created_at' => now()]
                    );
                }
            }

            if (! $dibuat) {
                DB::rollBack();
                return back()->with('error', 'Belum ada unit yang dipilih / tidak ada barang yang dikenal, jadi tidak ada order yang dibuat.');
            }

            $tujuan = 'pasif-import/modul_pasif/' . now()->format('Ymd-His') . '-' . Str::random(6) . '.' . pathinfo($path, PATHINFO_EXTENSION);
            Storage::disk('local')->put($tujuan, file_get_contents($path));
            $upd = [
                'path' => $tujuan, 'jumlah_unit' => count($dibuat), 'jumlah_baris' => $jumlahRow,
                'ringkasan' => json_encode([
                    'unit_dilewati' => $tanpaPilihan, 'kode_tak_dikenal' => array_keys($kodeAsing),
                    'murid' => $jumlahMurid, 'unit_kaos_tanpa_modul' => $tautan['tanpa_unit'],
                ]),
            ];
            if ($pathK && Schema::hasColumn('manual_pasif_imports', 'path_kaos')) {
                $tujuanK = 'pasif-import/kaos_atk_pasif/' . now()->format('Ymd-His') . '-' . Str::random(6) . '.' . pathinfo($pathK, PATHINFO_EXTENSION);
                Storage::disk('local')->put($tujuanK, file_get_contents($pathK));
                $upd += ['path_kaos' => $tujuanK, 'nama_file_kaos' => $namaFileK, 'sheet_kaos' => $sheetK, 'periode_kaos' => $kaos['periode'] ?? null];
            }
            $imp->update($upd);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Import Memo Pasif gagal: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }

        Storage::disk('local')->delete('pasif-import/tmp/' . $token);
        if ($tokenK) {
            Storage::disk('local')->delete('pasif-import/tmp/' . $tokenK);
        }

        $msg = 'Berhasil membuat <b>' . count($dibuat) . '</b> order memo Pasif (' . $jumlahRow . ' baris barang)'
             . ($pathK ? ', ' . $jumlahMurid . ' pemesan kaos/ATK tertaut (nama + NIM).' : '.');
        if ($tanpaPilihan) {
            $msg .= '<br>Unit tanpa pilihan (tidak dibuat): ' . e(implode(', ', array_slice($tanpaPilihan, 0, 8))) . (count($tanpaPilihan) > 8 ? ' dan lainnya' : '') . '.';
        }
        if ($kodeAsing) {
            $msg .= '<br>Kode barang tidak dikenal (dilewati): ' . e(implode(', ', array_slice(array_keys($kodeAsing), 0, 10))) . '.';
        }
        if ($tautan['tanpa_unit']) {
            $msg .= '<br>Unit di file Kaos & ATK yang tidak ada di Modul Pasif (tidak masuk): ' . e(implode(', ', $tautan['tanpa_unit'])) . '.';
        }

        return redirect()->route('order-manual-modul.import-pasif')->with('success', $msg);
    }

    // ------------------------------------------------------------------ cocokkan dengan order Shop (tanpa Kasdana)
    public function cocokkanShop()
    {
        $memo = ManualModulOrder::whereNotNull('jenis_pasif')
            ->where(fn ($q) => $q->whereNull('order_id')->orWhere('order_id', ''))
            ->get()->groupBy('manual_id');

        $dipakai = ManualModulOrder::whereNotNull('order_id')->where('order_id', '!=', '')->pluck('order_id')->unique()->flip();

        $cocok = 0; $belum = 0;
        foreach ($memo as $manualId => $rows) {
            $h = $rows->first();
            $cab = ltrim(trim((string) $h->billing_last_name), '0');
            $namaNorm = PasifUnitMatcher::norm($h->billing_first_name);
            if ($cab === '' && $namaNorm === '') {
                $belum++;
                continue;
            }
            $skuMemo = $rows->pluck('product_sku')->filter()->map(fn ($s) => strtoupper(trim($s)))->unique()->values();
            if ($skuMemo->isEmpty()) {
                $belum++;
                continue;
            }

            $q = BimbashopOrder::query()->whereNotNull('order_id');
            if ($cab !== '') {
                $q->where(function ($w) use ($cab) {
                    $w->where('billing_last_name', $cab)
                      ->orWhereRaw("TRIM(LEADING '0' FROM billing_last_name) = ?", [$cab]);
                });
            } else {
                $q->where('billing_first_name', 'like', '%' . trim((string) $h->billing_first_name) . '%');
            }
            if ($h->created_at) {
                $q->where('order_date', '>=', $h->created_at->copy()->subDay());
            }

            $terbaik = null; $skorTerbaik = 0;
            foreach ($q->get(['order_id', 'order_date', 'status', 'billing_first_name', 'item_sku'])->groupBy('order_id') as $oid => $items) {
                if (isset($dipakai[(string) $oid])) {
                    continue;
                }
                $nama = PasifUnitMatcher::norm($items->first()->billing_first_name);
                $namaOk = $nama === $namaNorm || ($nama !== '' && $namaNorm !== '' && levenshtein(substr($nama, 0, 200), substr($namaNorm, 0, 200)) <= 2);
                if (! $namaOk) {
                    continue;
                }
                $skuShop = $items->pluck('item_sku')->filter()->map(fn ($s) => strtoupper(trim($s)))->unique();
                $skor = $skuMemo->intersect($skuShop)->count() / max(1, $skuMemo->count());
                if ($skor < 0.5) {
                    continue;
                }
                if ($skor > $skorTerbaik || ($skor === $skorTerbaik && $terbaik && $items->first()->order_date < $terbaik->first()->order_date)) {
                    $skorTerbaik = $skor;
                    $terbaik = $items;
                }
            }

            if (! $terbaik) {
                $belum++;
                continue;
            }

            $shop = $terbaik->first();
            ManualModulOrder::where('manual_id', $manualId)->update([
                'order_id'         => (string) $shop->order_id,
                'order_date'       => $shop->order_date ?: $h->order_date,
                'status_bimbashop' => strtolower(trim((string) $shop->status)),
                'catatan'          => DB::raw("CONCAT(COALESCE(catatan,''), '\n[COCOK SHOP] " . now()->format('d/m/Y H:i') . "')"),
            ]);
            $dipakai[(string) $shop->order_id] = true;
            $cocok++;
        }

        return redirect()->route('order-manual-modul.import-pasif')->with('success',
            "Pencocokan order Shop selesai.<br>Ketemu dan ID Pesanan terisi: <b>{$cocok}</b> order<br>Belum ketemu di Shop: <b>{$belum}</b> order (coba lagi setelah order Shop diimport)."
        );
    }

    // ------------------------------------------------------------------ berkas & hapus
    public function berkas(Request $request, int $id)
    {
        $imp = ManualPasifImport::findOrFail($id);
        $kaos = $request->boolean('kaos');
        $path = $kaos ? ($imp->path_kaos ?? null) : $imp->path;
        $nama = $kaos ? ($imp->nama_file_kaos ?? null) : $imp->nama_file;
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('local')->download($path, $nama ?: basename($path));
    }

    public function hapus(int $id)
    {
        $imp = ManualPasifImport::findOrFail($id);

        if (ManualModulOrder::where('import_id', $imp->id)->where('is_processed', true)->exists()) {
            return back()->with('error', 'Sebagian order import ini sudah diproses, tidak bisa dihapus.');
        }

        DB::transaction(function () use ($imp) {
            ManualModulOrder::where('import_id', $imp->id)->delete();
            DB::table('manual_pasif_kaos_detail')->where('import_id', $imp->id)->delete();
            foreach ([$imp->path, $imp->path_kaos ?? null] as $f) {
                if ($f) {
                    Storage::disk('local')->delete($f);
                }
            }
            $imp->delete();
        });

        return redirect()->route('order-manual-modul.import-pasif')->with('success', 'Import beserta order memo-nya dihapus.');
    }

    // ------------------------------------------------------------------ pembantu
    /** @return array{0:string,1:string} [path lengkap, token] */
    private function berkasSementara(Request $request, string $param = 'token'): array
    {
        $token = (string) $request->input($param);
        if (! preg_match('/^[a-f0-9-]{36}\.(xlsx|xls)$/', $token) || ! Storage::disk('local')->exists('pasif-import/tmp/' . $token)) {
            abort(redirect()->route('order-manual-modul.import-pasif')->with('error', 'File sementara sudah tidak ada. Upload ulang file Excel-nya.'));
        }

        return [Storage::disk('local')->path('pasif-import/tmp/' . $token), $token];
    }

    /** kode (huruf besar) => Product, berdasarkan Label/SKU/Kode. */
    private function petaProduk(array $units): array
    {
        $kode = [];
        foreach ($units as $items) {
            foreach ($items as $it) {
                $kode[strtoupper($it['kode'])] = $it['kode'];
            }
        }
        $kode = array_values($kode);
        $peta = [];
        foreach (array_chunk($kode, 500) as $chunk) {
            $list = Product::query()->where(function ($q) use ($chunk) {
                $q->whereIn('label', $chunk)->orWhereIn('sku', $chunk)->orWhereIn('kode', $chunk);
            })->get();
            foreach ($list as $p) {
                foreach ([$p->label, $p->sku, $p->kode] as $k) {
                    $k = strtoupper(trim((string) $k));
                    if ($k !== '' && ! isset($peta[$k])) {
                        $peta[$k] = $p;
                    }
                }
            }
        }

        return $peta;
    }

    /**
     * Menautkan file Kaos & ATK ke unit di Modul Pasif: siapa (nama murid + NIM) yang memesan tiap kode.
     * Kaos & ATK TIDAK menambah/mengurangi qty order; hanya menjawab "KAXXXL ini siapa yang pesan".
     *
     * @return array{pemesan:array,detail:array,selisih:array,jumlah_murid:array,tanpa_unit:array}
     */
    private function tautkanPemesan(array $unitsModul, ?array $kaos): array
    {
        $hasil = ['pemesan' => [], 'detail' => [], 'selisih' => [], 'jumlah_murid' => [], 'tanpa_unit' => []];
        if (! $kaos) {
            return $hasil;
        }

        $namaModul = array_keys($unitsModul);
        foreach ($kaos['detail'] as $unitK => $murid) {
            $unit = $this->unitSama($unitK, $namaModul);
            if ($unit === null) {
                $hasil['tanpa_unit'][] = $unitK;
                continue;
            }
            foreach ($murid as $d) {
                $hasil['detail'][$unit][] = $d;
                foreach ($d['rincian'] as $r) {
                    $hasil['pemesan'][$unit][strtoupper($r['kode'])][] = ['nama' => $d['nama_murid'], 'nim' => $d['nim'], 'qty' => $r['qty']];
                }
            }
            $hasil['jumlah_murid'][$unit] = ($hasil['jumlah_murid'][$unit] ?? 0) + count($murid);
        }

        // selisih: jumlah di Modul vs jumlah menurut rincian murid (hanya kode yang muncul di file Kaos & ATK)
        foreach ($hasil['pemesan'] as $unit => $perKode) {
            $modul = [];
            foreach ($unitsModul[$unit] as $it) {
                $modul[strtoupper($it['kode'])] = ($modul[strtoupper($it['kode'])] ?? 0) + $it['qty'];
            }
            foreach ($perKode as $kode => $list) {
                $jml = array_sum(array_column($list, 'qty'));
                $m = $modul[$kode] ?? 0;
                if ($m !== $jml) {
                    $hasil['selisih'][$unit][] = $kode . ': Modul ' . $m . ' / rincian murid ' . $jml;
                }
            }
        }

        return $hasil;
    }

    /** Nama unit di file Kaos & ATK -> nama unit yang sama di Modul Pasif (sama setelah dinormalkan, atau selisih <= 2 huruf dan unik). */
    private function unitSama(string $nama, array $daftar): ?string
    {
        $n = PasifUnitMatcher::norm($nama);
        $dekat = [];
        foreach ($daftar as $u) {
            $nu = PasifUnitMatcher::norm($u);
            if ($nu === $n) {
                return $u;
            }
            if (strlen($nu) < 250 && strlen($n) < 250 && levenshtein($n, $nu) <= 2) {
                $dekat[] = $u;
            }
        }

        return count($dekat) === 1 ? $dekat[0] : null;
    }

    private function teksPemesan(array $list): string
    {
        $t = implode('; ', array_map(fn ($p) => $p['nama'] . ($p['nim'] !== '' ? ' (' . $p['nim'] . ')' : '') . ($p['qty'] > 1 ? ' x' . $p['qty'] : ''), $list));

        return mb_strlen($t) > 3000 ? mb_substr($t, 0, 2990) . ' ...' : $t;
    }

    private function manualIdBaru(): string
    {
        $prefix = 'MM-' . date('Ymd') . '-';
        $terakhir = ManualModulOrder::where('manual_id', 'like', $prefix . '%')->lockForUpdate()->orderByDesc('manual_id')->value('manual_id');
        $no = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix . str_pad((string) $no, 4, '0', STR_PAD_LEFT);
    }
}
