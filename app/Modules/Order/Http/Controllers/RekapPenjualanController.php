<?php

namespace App\Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Models\Product;
use App\Modules\Order\Models\LogistikAktif;
use App\Modules\Order\Models\LogistikAktifItem;
use App\Modules\Order\Models\LogistikPasif;
use App\Modules\Order\Models\LogistikPasifItem;
use App\Modules\Order\Support\RumahJakarta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rekap Penjualan per produk x bulan, diambil dari halaman Penjualan:
 *   Jakarta  : JKT, JKTP, DLC, EBT, INV, BSS  (tabel jakarta_* + jakarta_*_items)
 *   Logistik : Vendor Aktif, Vendor Pasif     (tabel logistik_* + logistik_*_items)
 *
 * Aturan hitung:
 *  - Default hanya order yang sudah DIBAYAR (status pembayaran SUCCESS / SETTLED / MANUAL / LICENSI / DEPOSIT) dan status pesanan
 *    bukan cancelled / failed / refunded (on-hold tetap dihitung, sama dengan Excel stok). Sisanya ditampilkan sebagai catatan "tidak dihitung".
 *  - Order dengan Nama Unit "Stokis Jakarta Aktif/Pasif" (Jakarta maupun Logistik) = transfer stok gudang, tidak dihitung sama sekali.
 *  - Bulan menurut tanggal bayar (payment_date, bila kosong memakai tanggal pesan), bisa diganti tanggal pesan.
 *  - Qty = qty item order x Isi (Master Produk). Rp = subtotal item (qty order x harga jual), tidak dikali Isi.
 */
class RekapPenjualanController extends Controller
{
    private const STATUS_BAYAR = ['SUCCESS', 'SETTLED', 'MANUAL', 'LICENSI', 'DEPOSIT'];
    /** Stokis Pasif logistik yang order-nya tidak masuk tabel Jakarta/Logistik: dibaca langsung dari biMBA Shop (SKU {EDISI}-SMG dst). */
    /** Batas tanggal (Y-m-d) bila filter "sampai tanggal" diisi; null = tanpa batas. Diatur ulang tiap olahRekap(). */
    private ?string $batasTgl = null;
    /** Batas awal tanggal (Y-m-d) bila filter "dari tanggal" diisi; null = tanpa batas. */
    private ?string $batasAwal = null;

    /** kode Stokis Pasif Shop (SMG/SBY/SGN/YYK) yang ikut dihitung pada mode Excel; kosong = tidak ada */
    private array $kodePasif = [];

    /** true = rekap dikelompokkan per Stokis (Nama Unit), bukan per produk */
    private bool $perStokis = false;

    private const KODE_SHOP = ['SMG', 'SBY', 'SGN', 'YYK'];

    /** Kode stokis pada akhir SKU (-SRG1, -TNG3, ...): order ber-SKU ini bukan B1A/produk JKT/JKTP/LG */
    private const KODE_STOKIS = [
        'PUA1', 'PUA2', 'PUA3', 'DPK1', 'SRG1', 'KWG1', 'BKS1', 'BGR1', 'TNG1', 'SNG', 'BGRT', 'PWK', 'TNG2', 'KNG', 'IDM',
        'SKB1', 'SKB2', 'BDG1', 'BDG2', 'CIL1', 'SRG2', 'DPR1', 'KWG2', 'BGR3', 'SMG', 'SBY', 'YYK',
        'YK1', 'GR2', 'ENB', 'RB1', 'TNG3',
    ];
    /** Status order Shop yang BUKAN penjualan; status lain (processing, completed, packed, dst) dianggap sudah dibayar. */
    private const STATUS_SHOP_TIDAK = ['cancelled', 'canceled', 'failed', 'refunded', 'on-hold', 'on_hold', 'onhold', 'on hold', 'pending', 'pending payment', 'cancel-request', 'trash', 'draft', 'auto-draft', 'checkout-draft'];
    private const STATUS_GAGAL = ['cancelled', 'canceled', 'failed', 'refunded'];

    /**
     * PONDASI REKAP (daftar putih): hanya order dengan status Shop dan metode bayar berikut yang dihitung.
     * Sumber yang dihitung: JKT, JKTP, LG (Logistik Aktif + Pasif) dan Stokis Pasif Sragen (SGN).
     * Status / metode lain (cancelled, refunded, failed, pending, cancel-request, dst.) tidak masuk rekap.
     */
    private const STATUS_MASUK = ['completed', 'on-hold', 'processing', 'checkout-draft', 'packed', 'shipping'];
    private const METODE_MASUK = ['bacs', 'cheque', 'cod', 'lunaz_payment_gateway', 'other', 'wallet'];

    /** SQL: status order dinormalkan (huruf kecil, tanpa awalan wc-, spasi/garis bawah jadi strip) */
    private function sqlStatusNorm(string $kolom): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(COALESCE($kolom,''))),'wc-',''),'_','-'),' ','-'),'onhold','on-hold')";
    }

    /** Halaman isian pemakaian Staterkit per bulan. */
    public function staterkit(Request $request)
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $bulan = max(1, min(12, (int) $request->get('bulan', now()->month)));
        $ada = Schema::hasTable('rekap_staterkit') && Schema::hasColumn('rekap_staterkit', 'keterangan');
        $data = $ada
            ? DB::table('rekap_staterkit')->where('tahun', $tahun)->where('bulan', $bulan)->orderBy('label')->get()
            : collect();

        return view('order::penjualan.staterkit', compact('tahun', 'bulan', 'ada', 'data'));
    }

    public function staterkitSimpan(Request $request)
    {
        abort_unless(Schema::hasTable('rekap_staterkit') && Schema::hasColumn('rekap_staterkit', 'keterangan'), 500, 'Tabel penyesuaian belum siap: jalankan php artisan migrate.');
        $tahun = (int) $request->input('tahun');
        $bulan = max(1, min(12, (int) $request->input('bulan')));
        $n = 0;
        foreach (preg_split('/\R/', (string) $request->input('isi')) as $baris) {
            $bagian = preg_split('/[\s,;:]+/', trim($baris));
            if (count($bagian) < 2 || ! is_numeric($bagian[1])) {
                continue;
            }
            $label = trim($bagian[0]);
            DB::table('rekap_staterkit')->updateOrInsert(
                ['tahun' => $tahun, 'bulan' => $bulan, 'label' => $label, 'keterangan' => 'Staterkit'],
                ['qty' => (int) $bagian[1], 'updated_at' => now(), 'created_at' => now()]
            );
            $n++;
        }

        return redirect()->route('penjualan.rekap.staterkit', ['tahun' => $tahun, 'bulan' => $bulan])->with('ok', $n . ' baris Staterkit disimpan.');
    }

    /** Normalisasi label untuk mendeteksi produk yang sama dengan penulisan berbeda (M93 = M93-DLC, BCABS.01 = BCABS01). */
    private function normLabel(string $l): string
    {
        $l = strtoupper(trim($l));
        $l = preg_replace('/[-_\s]*(DLC|JKTP|JKT|LG|INV|EBT|BSS)$/', '', $l);

        return preg_replace('/[^A-Z0-9]/', '', $l);
    }

    /** Impor Staterkit dan penjualan "di luar aplikasi" dari sheet Global Stok Excel. Mengganti semua isian bulan itu. */
    public function staterkitImpor(Request $request)
    {
        @ini_set('memory_limit', '768M');
        @set_time_limit(300);
        abort_unless(Schema::hasTable('rekap_staterkit') && Schema::hasColumn('rekap_staterkit', 'keterangan'), 500, 'Jalankan php artisan migrate dulu.');
        $request->validate(['berkas' => 'required|file|mimes:xlsx,xlsm', 'tahun' => 'required|integer', 'bulan' => 'required|integer|min:1|max:12']);
        $tahun = (int) $request->input('tahun');
        $bulan = (int) $request->input('bulan');
        $sertakan = $request->boolean('luar_aplikasi', true);

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($request->file('berkas')->getRealPath());
        $reader->setReadDataOnly(true);
        $buku = $reader->load($request->file('berkas')->getRealPath());
        $ws = null;
        foreach ($buku->getWorksheetIterator() as $sh) {
            if (stripos($sh->getTitle(), 'Global Stok') === 0) {
                $ws = $sh;
                break;
            }
        }
        if (! $ws) {
            return back()->with('error', 'Sheet "Global Stok ..." tidak ditemukan di file itu.');
        }
        $data = $ws->toArray(null, false, false, false);

        $hr = null;
        $kol = [];
        foreach (array_slice($data, 0, 12, true) as $i => $row) {
            foreach ($row as $j => $v) {
                if (trim((string) $v) === 'Label') {
                    $hr = $i;
                }
            }
            if ($hr !== null) {
                foreach ($row as $j => $v) {
                    $kol[trim((string) $v)] = $j;
                }
                break;
            }
        }
        foreach (['Label', 'Jkt Staterkit', 'TOTAL JUAL'] as $w) {
            if ($hr === null || ! isset($kol[$w])) {
                return back()->with('error', 'Kolom "' . $w . '" tidak ditemukan di sheet Global Stok.');
            }
        }

        // hapus isian bulan ini, lalu hitung total program tanpa isian itu
        DB::table('rekap_staterkit')->where('tahun', $tahun)->where('bulan', $bulan)->delete();
        $hasilProgram = $this->olahRekap(Request::create('/', 'GET', [
            'tahun' => $tahun, 'dari' => $bulan, 'sampai' => $bulan, 'status' => 'excel', 'tanggal' => 'bayar',
        ]));
        $labelProgram = [];
        foreach ($hasilProgram['baris'] as $b) {
            $labelProgram[$this->normLabel((string) $b['label'])] = true;
        }

        $nSk = $qSk = $nLu = $qLu = 0;
        $lewat = [];
        $simpan = [];
        for ($i = $hr + 1, $n = count($data); $i < $n; $i++) {
            $r = $data[$i];
            $label = trim((string) ($r[$kol['Label']] ?? ''));
            if ($label === '') {
                continue;
            }
            $sk = (int) round((float) ($r[$kol['Jkt Staterkit']] ?? 0));
            $total = (int) round((float) ($r[$kol['TOTAL JUAL']] ?? 0));
            if ($sk > 0) {
                $simpan[] = ['label' => $label, 'keterangan' => 'Staterkit (impor)', 'qty' => $sk];
                $nSk++;
                $qSk += $sk;
            }
            $sisa = $total - $sk;
            if ($sertakan && $sisa > 0) {
                if (isset($labelProgram[$this->normLabel($label)])) {
                    continue; // produk sudah ada di program (atau labelnya mirip): selisihnya diperiksa manual, bukan ditutup
                }
                $simpan[] = ['label' => $label, 'keterangan' => 'Di luar aplikasi (impor)', 'qty' => $sisa];
                $nLu++;
                $qLu += $sisa;
            }
        }
        foreach (array_chunk($simpan, 300) as $potong) {
            DB::table('rekap_staterkit')->insert(array_map(fn ($x) => $x + ['tahun' => $tahun, 'bulan' => $bulan, 'created_at' => now(), 'updated_at' => now()], $potong));
        }

        return redirect()->route('penjualan.rekap.staterkit', ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('ok', "Impor selesai. Staterkit: {$nSk} produk ({$qSk}). Di luar aplikasi: {$nLu} produk ({$qLu}). Produk yang sudah ada di program tidak ditambah.");
    }

    public function staterkitHapus(Request $request, int $id)
    {
        $r = DB::table('rekap_staterkit')->where('id', $id)->first();
        DB::table('rekap_staterkit')->where('id', $id)->delete();

        return redirect()->route('penjualan.rekap.staterkit', ['tahun' => $r->tahun ?? now()->year, 'bulan' => $r->bulan ?? now()->month])->with('ok', 'Baris dihapus.');
    }

    /**
     * Uji rekap terhadap Excel "Global Stok": unggah file, bandingkan per label (JUAL STOKIS, Jkt Aktif, Jkt Pasif,
     * Staterkit, TOTAL JUAL) dengan hasil rekap mode Excel pada bulan yang sama. File hanya dibaca sementara, tidak disimpan.
     */
    public function banding(Request $request)
    {
        return view('order::penjualan.rekap_banding', ['hasil' => null, 'tahun' => (int) $request->get('tahun', now()->year), 'bulan' => (int) $request->get('bulan', now()->month), 'kodePasif' => [], 'sampaiTgl' => '', 'kodeShop' => self::KODE_SHOP]);
    }

    public function bandingProses(Request $request)
    {
        @ini_set('memory_limit', '768M');
        @set_time_limit(300);
        $request->validate(['berkas' => 'required|file|mimes:xlsx,xlsm', 'tahun' => 'required|integer', 'bulan' => 'required|integer|min:1|max:12']);
        $tahun = (int) $request->input('tahun');
        $bulan = (int) $request->input('bulan');
        $kodePasif = array_values(array_intersect(self::KODE_SHOP, (array) $request->input('pasif_kode', [])));
        $sampaiTgl = trim((string) $request->input('sampai_tgl', ''));
        $tampil = [
            'tahun' => $tahun, 'bulan' => $bulan, 'kodePasif' => $kodePasif, 'sampaiTgl' => $sampaiTgl, 'kodeShop' => self::KODE_SHOP,
        ];

        $path = $request->file('berkas')->getRealPath();
        try {
            [$data, $namaSheet] = $this->bacaSheetGlobalStok($path);
        } catch (\Throwable $e) {
            return view('order::penjualan.rekap_banding', $tampil + ['hasil' => null, 'error' => 'File tidak bisa dibaca: ' . $e->getMessage()]);
        }
        if ($data === null) {
            return view('order::penjualan.rekap_banding', $tampil + ['hasil' => null, 'error' => 'Sheet "Global Stok ..." tidak ditemukan di file itu.']);
        }

        $hr = null;
        $kol = [];
        foreach (array_slice($data, 0, 12, true) as $i => $row) {
            foreach ($row as $v) {
                if (in_array(strtoupper(trim((string) $v)), ['LABEL', 'KODE'], true)) {
                    $hr = $i;
                }
            }
            if ($hr !== null) {
                foreach ($row as $j => $v) {
                    $kol[str_replace("'", '', strtoupper(trim((string) $v)))] = $j;
                }
                break;
            }
        }
        $kLabel = $kol['LABEL'] ?? ($kol['KODE'] ?? null);
        foreach (['TOTAL JUAL' => 'TOTAL JUAL'] as $w) {
            if ($hr === null || $kLabel === null || ! isset($kol[$w])) {
                return view('order::penjualan.rekap_banding', $tampil + ['hasil' => null])->with('error', 'Kolom Label/KODE atau TOTAL JUAL tidak ditemukan.');
            }
        }
        $ambil = fn (array $row, string $nama) => isset($kol[$nama]) && is_numeric($row[$kol[$nama]] ?? null) ? (float) $row[$kol[$nama]] : 0.0;

        $excel = [];
        $dibaca = 0;
        foreach ($data as $ri => $row) {
            if ($ri <= $hr) {
                continue;
            }
            $lbl = trim((string) ($row[$kLabel] ?? ''));
            if ($lbl === '') {
                continue;
            }
            $k = mb_strtoupper($lbl);
            $e = $excel[$k] ?? ['label' => $lbl, 'stokis' => 0, 'aktif' => 0, 'pasif' => 0, 'stat' => 0, 'total' => 0];
            $e['stokis'] += $ambil($row, 'JUAL STOKIS');
            $e['aktif'] += $ambil($row, 'JKT AKTIF');
            $e['pasif'] += $ambil($row, 'JKT PASIF');
            $e['stat'] += $ambil($row, 'JKT STATERKIT') + $ambil($row, 'JKT DLC');
            $e['total'] += $ambil($row, 'TOTAL JUAL');
            $excel[$k] = $e;
            $dibaca++;
        }
        $tampil['diag'] = 'Sheet "' . $namaSheet . '", baris judul ke-' . ($hr + 1) . ', kolom label ' . $kLabel . ', ' . $dibaca . ' baris produk terbaca, jumlah TOTAL JUAL Excel ' . number_format(array_sum(array_column($excel, 'total')), 0, ',', '.') . '.';
        unset($data);

        // hasil rekap per kelompok, mode Excel, bulan yang sama
        $dasar = ['tahun' => $tahun, 'bulan' => $bulan, 'status' => 'excel', 'tanggal' => 'bayar', 'pasif_kode' => $kodePasif];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampaiTgl)) {
            $dasar['sampai_tgl'] = $sampaiTgl;
        }
        $ambilRekap = function (string $sumber) use ($dasar) {
            $d = $this->olahRekap(Request::create('/', 'GET', $dasar + ['sumber' => $sumber]));
            $o = [];
            foreach ($d['baris'] as $b) {
                $o[mb_strtoupper(trim($b['label']))] = ['label' => $b['label'], 'n' => (float) $b['total']];
            }

            return $o;
        };
        $jak = $ambilRekap('jakarta');
        $jkt = $ambilRekap('JKT');
        $jktp = $ambilRekap('JKTP');
        $log = $ambilRekap('logistik');

        $tot = [];
        foreach ([$jak, $log] as $sumberTot) {
            foreach ($sumberTot as $k => $v) {
                $tot[$k] = ['label' => $v['label'], 'n' => ($tot[$k]['n'] ?? 0) + $v['n']];
            }
        }
        $app = [];
        foreach ($tot as $k => $v) {
            $app[$k] = ['label' => $v['label'], 'total' => $v['n'], 'aktif' => $jkt[$k]['n'] ?? 0, 'pasif' => $jktp[$k]['n'] ?? 0, 'stokis' => $log[$k]['n'] ?? 0];
            $app[$k]['stat'] = $app[$k]['total'] - $app[$k]['aktif'] - $app[$k]['pasif'] - $app[$k]['stokis'];
        }

        $baris = [];
        $ringkas = ['label_sama' => 0, 'label_beda' => 0, 'excel_total' => 0, 'app_total' => 0];
        $sum = ['stokis' => [0, 0], 'aktif' => [0, 0], 'pasif' => [0, 0], 'stat' => [0, 0], 'total' => [0, 0]];
        foreach (array_unique(array_merge(array_keys($excel), array_keys($app))) as $k) {
            $e = $excel[$k] ?? ['label' => $app[$k]['label'], 'stokis' => 0, 'aktif' => 0, 'pasif' => 0, 'stat' => 0, 'total' => 0];
            $a = $app[$k] ?? ['label' => $e['label'], 'stokis' => 0, 'aktif' => 0, 'pasif' => 0, 'stat' => 0, 'total' => 0];
            if ($e['total'] == 0 && $a['total'] == 0 && $e['stokis'] == 0 && $e['aktif'] == 0 && $e['pasif'] == 0) {
                continue;
            }
            foreach (array_keys($sum) as $g) {
                $sum[$g][0] += $e[$g];
                $sum[$g][1] += $a[$g];
            }
            $selisih = $a['total'] - $e['total'];
            $selisih == 0 ? $ringkas['label_sama']++ : $ringkas['label_beda']++;
            $baris[] = ['label' => $e['label'], 'e' => $e, 'a' => $a, 'selisih' => $selisih, 'ada' => isset($excel[$k]) ? (isset($app[$k]) ? 'dua' : 'excel') : 'app'];
        }
        usort($baris, fn ($x, $y) => abs($y['selisih']) <=> abs($x['selisih']) ?: strnatcasecmp($x['label'], $y['label']));
        $ringkas['excel_total'] = $sum['total'][0];
        $ringkas['app_total'] = $sum['total'][1];

        return view('order::penjualan.rekap_banding', $tampil + ['hasil' => ['baris' => $baris, 'ringkas' => $ringkas, 'sum' => $sum]]);
    }

        /**
     * Baca satu sheet "Global Stok ..." langsung dari XML xlsx (nilai tersimpan / cache, tanpa memuat seluruh buku kerja).
     * Mengembalikan [baris => [indeksKolom => nilai], namaSheet] atau [null, null].
     */
    private function bacaSheetGlobalStok(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('bukan berkas xlsx yang valid');
        }
        try {
            $ns = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            $wb = simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'));
            $rels = simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));
            $target = [];
            foreach ($rels->Relationship as $r) {
                $target[(string) $r['Id']] = (string) $r['Target'];
            }
            $nama = null;
            $file = null;
            foreach ($wb->sheets->sheet as $sh) {
                if (stripos((string) $sh['name'], 'Global Stok') === 0) {
                    $nama = (string) $sh['name'];
                    $t = $target[(string) $sh->attributes($ns)['id']] ?? null;
                    $file = $t ? (str_starts_with($t, '/') ? ltrim($t, '/') : 'xl/' . $t) : null;
                    break;
                }
            }
            if (! $nama || ! $file) {
                return [null, null];
            }

            $strs = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $xr = new \XMLReader();
                $xr->XML((string) $zip->getFromName('xl/sharedStrings.xml'));
                $ok = $xr->read();
                while ($ok) {
                    if ($xr->nodeType === \XMLReader::ELEMENT && $xr->name === 'si') {
                        $n = simplexml_load_string($xr->readOuterXml());
                        $t = '';
                        foreach ($n->xpath('.//*[local-name()="t"]') ?: [] as $x) {
                            $t .= (string) $x;
                        }
                        $strs[] = $t;
                        $ok = $xr->next();
                        continue;
                    }
                    $ok = $xr->read();
                }
                $xr->close();
            }

            $xr = new \XMLReader();
            $xr->XML((string) $zip->getFromName($file));
            $data = [];
            $ok = $xr->read();
            while ($ok) {
                if ($xr->nodeType !== \XMLReader::ELEMENT || $xr->name !== 'row') {
                    $ok = $xr->read();
                    continue;
                }
                $row = simplexml_load_string($xr->readOuterXml());
                $r = (int) $row['r'] - 1;
                $baris = [];
                foreach ($row->c as $c) {
                    $ref = preg_replace('/\d+/', '', (string) $c['r']);
                    $idx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($ref) - 1;
                    $v = isset($c->v) ? (string) $c->v : null;
                    $tipe = (string) $c['t'];
                    if ($tipe === 's' && $v !== null) {
                        $v = $strs[(int) $v] ?? '';
                    } elseif ($tipe === 'inlineStr') {
                        $v = (string) ($c->is->t ?? '');
                    } elseif ($v !== null && $tipe !== 'str' && is_numeric($v)) {
                        $v = $v + 0;
                    }
                    if ($v !== null && $v !== '') {
                        $baris[$idx] = $v;
                    }
                }
                $data[$r] = $baris;
                $ok = $xr->next();
            }
            $xr->close();

            return [$data, $nama];
        } finally {
            $zip->close();
        }
    }

    /**
     * Wadah Rekap Penjualan: daftar rekap per tahun (2025, 2026, 2027, dst.). Klik "Buka rekap" untuk membuka rekap tahun itu.
     * Tahun yang tampil = semua tahun yang punya order di tabel Jakarta/Logistik, ditambah tahun berjalan.
     */
    /** Daftar Rekap: rekap yang sudah dibuat (angka dibekukan saat tombol Rekap ditekan). */
    public function daftarTahun(Request $request)
    {
        $ada = Schema::hasTable('rekap_penjualan_arsip');
        $tahunDipilih = (int) $request->get('tahun', 0);
        $semuaTahun = $ada ? DB::table('rekap_penjualan_arsip')->distinct()->orderByDesc('tahun')->pluck('tahun')->all() : [];
        $daftar = $ada
            ? DB::table('rekap_penjualan_arsip')
                ->select('id', 'nama', 'tahun', 'dari_tgl', 'sampai_tgl', 'periode_label', 'jumlah_produk', 'total_qty', 'total_rp', 'created_at')
                ->when($tahunDipilih > 0, fn ($q) => $q->where('tahun', $tahunDipilih))
                ->orderByDesc('id')->get()
            : collect();

        return view('order::penjualan.rekap_tahun', [
            'daftar'        => $daftar,
            'semuaTahun'    => $semuaTahun,
            'filterTahun'   => $tahunDipilih,
            'tabelAda'      => $ada,
        ]);
    }

    /** Tombol "Rekap": simpan hasil rekap dengan filter yang sedang dipakai (angka dibekukan). */
    public function simpan(Request $request)
    {
        if (! Schema::hasTable('rekap_penjualan_arsip')) {
            return back()->with('error', 'Tabel rekap belum ada. Jalankan: php artisan migrate');
        }
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $d = $this->olahRekap($request);
        $awal = $this->batasAwal ?? sprintf('%04d-%02d-01', $d['tahun'], $d['dari']);
        $akhir = $this->batasTgl ?? date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $d['tahun'], $d['sampai'])));
        $nama = trim((string) $request->input('nama_rekap', ''));
        if ($nama === '') {
            $nama = 'REKAP PENJUALAN ' . $d['labelTotal'];
        }
        $filter = collect($request->except(['_token', 'nama_rekap']))->all();

        $id = DB::table('rekap_penjualan_arsip')->insertGetId([
            'nama'          => mb_substr($nama, 0, 190),
            'tahun'         => $d['tahun'],
            'dari_tgl'      => $awal,
            'sampai_tgl'    => $akhir,
            'periode_label' => mb_substr((string) $d['labelTotal'] . ' · ' . $d['namaSumber'], 0, 250),
            'jumlah_produk' => count($d['baris']),
            'total_qty'     => (int) array_sum($d['totalBulan']),
            'total_rp'      => (float) $d['totalNilai'],
            'filter'        => json_encode($filter, JSON_UNESCAPED_UNICODE),
            'data'          => json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
            'dibuat_oleh'   => auth()->id(),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return redirect()->route('penjualan.rekap.arsip', $id)->with('success', 'Rekap tersimpan. Angkanya dibekukan dan tidak berubah walau ada order baru.');
    }

    private function muatArsip(int $id): array
    {
        $row = DB::table('rekap_penjualan_arsip')->where('id', $id)->first();
        abort_if(! $row, 404);
        $d = json_decode((string) $row->data, true) ?: [];
        $d['arsip'] = $row;

        return $d;
    }

    public function arsip(int $id)
    {
        return view('order::penjualan.rekap', $this->muatArsip($id));
    }

    public function arsipPdf(int $id)
    {
        return $this->pdfDari($this->muatArsip($id));
    }

    public function arsipExcel(int $id)
    {
        return $this->excelDari($this->muatArsip($id));
    }

    public function arsipHapus(int $id)
    {
        DB::table('rekap_penjualan_arsip')->where('id', $id)->delete();

        return redirect()->route('penjualan.rekap.tahun')->with('success', 'Rekap dihapus.');
    }

    public function index(Request $request)
    {
        return view('order::penjualan.rekap', $this->olahRekap($request));
    }

    /** Rekap per Stokis: baris = stokis (Nama Unit), kolom = bulan; filter sama dengan Rekap Penjualan. */
    public function indexStokis(Request $request)
    {
        $this->perStokis = true;

        return view('order::penjualan.rekap', $this->olahRekap($request));
    }

    public function excelStokis(Request $request)
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return back()->with('error', 'Pembuat Excel belum terpasang (paket maatwebsite/excel / phpoffice/phpspreadsheet).');
        }
        @ini_set('memory_limit', '512M');
        $this->perStokis = true;
        $d = $this->olahRekap($request);
        $kol = range($d['dari'], $d['sampai']);
        $huruf = fn (int $n) => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($n);

        $buku = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ws = $buku->getActiveSheet();
        $ws->setTitle('Per Stokis');
        $ws->setCellValue('A1', 'biMBA-AIUEO Logistik');
        $ws->setCellValue('A2', 'Rekap Penjualan per Stokis ' . $d['labelTotal'] . ' (' . $d['namaSumber'] . ')');
        $ws->getStyle('A1')->getFont()->setBold(true)->getColor()->setRGB('E85D2A');
        $ws->getStyle('A2')->getFont()->setBold(true)->setSize(13);

        $kepala = ['No', 'Stokis (Nama Unit)', 'No Cab'];
        foreach ($kol as $m) {
            $kepala[] = $d['namaBulan'][$m];
        }
        array_push($kepala, 'Total Qty', 'Total Rupiah', 'Jumlah Order');
        foreach ($kepala as $i => $t) {
            $ws->setCellValue([$i + 1, 4], $t);
        }
        $r = 5;
        foreach ($d['baris'] as $i => $b) {
            $c = 1;
            $ws->setCellValue([$c++, $r], $i + 1);
            $ws->setCellValue([$c++, $r], $b['label']);
            $ws->setCellValue([$c++, $r], $b['nama']);
            foreach ($kol as $m) {
                $ws->setCellValue([$c++, $r], (int) ($b['bulan'][$m] ?? 0));
            }
            $ws->setCellValue([$c++, $r], (int) $b['total']);
            $ws->setCellValue([$c++, $r], (float) $b['nilai']);
            $ws->setCellValue([$c++, $r], (int) ($b['jml_order'] ?? 0));
            $r++;
        }
        $c = 3;
        $ws->setCellValue([$c++, $r], 'TOTAL');
        foreach ($kol as $m) {
            $ws->setCellValue([$c++, $r], (int) ($d['totalBulan'][$m] ?? 0));
        }
        $ws->setCellValue([$c++, $r], (int) array_sum($d['totalBulan']));
        $ws->setCellValue([$c++, $r], (float) $d['totalNilai']);
        $ws->setCellValue([$c++, $r], (int) ($d['totalOrder'] ?? 0));
        $nKol = count($kepala);
        $ws->getStyle('A4:' . $huruf($nKol) . '4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $ws->getStyle('A4:' . $huruf($nKol) . '4')->getFill()->setFillType('solid')->getStartColor()->setRGB('162749');
        $ws->getStyle('A' . $r . ':' . $huruf($nKol) . $r)->getFont()->setBold(true);
        $ws->getStyle('D5:' . $huruf($nKol) . $r)->getNumberFormat()->setFormatCode('#,##0');
        $ws->getColumnDimension('B')->setWidth(36);
        $ws->getColumnDimension('C')->setWidth(12);
        for ($k = 4; $k <= $nKol; $k++) {
            $ws->getColumnDimension($huruf($k))->setWidth(14);
        }
        $ws->freezePane('D5');

        return response()->streamDownload(function () use ($buku) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($buku))->save('php://output');
        }, 'Rekap-Penjualan-per-Stokis-' . $d['tahun'] . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function pdf(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        return $this->pdfDari($this->olahRekap($request));
    }

    private function pdfDari(array $d)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        try {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('order::penjualan.pdf_rekap', $d)
                ->setPaper('a4', 'landscape')
                ->setOptions(['enable_php' => true, 'isPhpEnabled' => true, 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true, 'dpi' => 72])
                ->stream('Rekap-Penjualan.pdf');
        } catch (\Throwable $e) {
            report($e);

            return response('PDF gagal dibuat: ' . $e->getMessage() . ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']', 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
    }

    public function excel(Request $request)
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return back()->with('error', 'Pembuat Excel belum terpasang (paket maatwebsite/excel / phpoffice/phpspreadsheet).');
        }

        return $this->excelDari($this->olahRekap($request));
    }

    private function excelDari(array $d)
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return back()->with('error', 'Pembuat Excel belum terpasang (paket maatwebsite/excel / phpoffice/phpspreadsheet).');
        }

        $kol = range($d['dari'], $d['sampai']);
        $nm = $d['namaBulan'];
        $huruf = fn (int $n) => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($n);

        $buku = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // ---- Sheet 1: Qty ----
        $ws = $buku->getActiveSheet();
        $ws->setTitle('Qty');
        $ws->setCellValue('A1', 'biMBA-AIUEO Logistik');
        $ws->setCellValue('A2', 'Rekap Penjualan ' . $d['labelTotal'] . ' (' . $d['namaSumber'] . ')');
        $ws->getStyle('A1')->getFont()->setBold(true)->getColor()->setRGB('E85D2A');
        $ws->getStyle('A2')->getFont()->setBold(true)->setSize(13);

        $kepala = ['No', 'Label', 'Nama Produk', 'Kategori', 'Jenis'];
        foreach ($kol as $m) {
            $kepala[] = $nm[$m];
        }
        array_push($kepala, 'Total Qty', 'Total Rupiah', 'Rata-rata (qty)', 'Rata-rata (Rp)');
        foreach ($kepala as $i => $t) {
            $ws->setCellValue([$i + 1, 4], $t);
        }
        $r = 5;
        foreach ($d['baris'] as $i => $b) {
            $c = 1;
            $ws->setCellValue([$c++, $r], $i + 1);
            $ws->setCellValue([$c++, $r], $b['label']);
            $ws->setCellValue([$c++, $r], $b['nama']);
            $ws->setCellValue([$c++, $r], $b['kategori'] ?? '');
            $ws->setCellValue([$c++, $r], $b['jenis'] ?? '');
            foreach ($kol as $m) {
                $ws->setCellValue([$c++, $r], (int) ($b['bulan'][$m] ?? 0));
            }
            $ws->setCellValue([$c++, $r], (int) $b['total']);
            $ws->setCellValue([$c++, $r], (float) $b['nilai']);
            $ws->setCellValue([$c++, $r], round($b['rata'], 1));
            $ws->setCellValue([$c++, $r], round($b['rp_rata']));
            $r++;
        }
        // baris total
        $c = 5;
        $ws->setCellValue([$c++, $r], 'TOTAL');
        foreach ($kol as $m) {
            $ws->setCellValue([$c++, $r], (int) ($d['totalBulan'][$m] ?? 0));
        }
        $ws->setCellValue([$c++, $r], (int) array_sum($d['totalBulan']));
        $ws->setCellValue([$c++, $r], (float) $d['totalNilai']);
        $ws->setCellValue([$c++, $r], round($d['jumlahRata'], 1));
        $ws->setCellValue([$c++, $r], round($d['totalRpRata']));
        $nKol = count($kepala);
        $ws->getStyle('A4:' . $huruf($nKol) . '4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $ws->getStyle('A4:' . $huruf($nKol) . '4')->getFill()->setFillType('solid')->getStartColor()->setRGB('162749');
        $ws->getStyle('A' . $r . ':' . $huruf($nKol) . $r)->getFont()->setBold(true);
        $ws->getStyle('F5:' . $huruf($nKol) . $r)->getNumberFormat()->setFormatCode('#,##0');
        $ws->getColumnDimension('B')->setWidth(14);
        $ws->getColumnDimension('C')->setWidth(36);
        $ws->getColumnDimension('D')->setWidth(18);
        $ws->getColumnDimension('E')->setWidth(18);
        for ($k = 6; $k <= $nKol; $k++) {
            $ws->getColumnDimension($huruf($k))->setWidth(14);
        }
        $ws->freezePane('D5');

        // ---- Sheet 2: Rupiah per bulan ----
        $ws2 = $buku->createSheet();
        $ws2->setTitle('Rupiah');
        $kep2 = ['No', 'Label', 'Nama Produk'];
        foreach ($kol as $m) {
            $kep2[] = $nm[$m];
        }
        $kep2[] = 'Total Rupiah';
        foreach ($kep2 as $i => $t) {
            $ws2->setCellValue([$i + 1, 1], $t);
        }
        $r2 = 2;
        foreach ($d['baris'] as $i => $b) {
            $c = 1;
            $ws2->setCellValue([$c++, $r2], $i + 1);
            $ws2->setCellValue([$c++, $r2], $b['label']);
            $ws2->setCellValue([$c++, $r2], $b['nama']);
            foreach ($kol as $m) {
                $ws2->setCellValue([$c++, $r2], (float) ($b['rp'][$m] ?? 0));
            }
            $ws2->setCellValue([$c++, $r2], (float) $b['nilai']);
            $r2++;
        }
        $c = 3;
        $ws2->setCellValue([$c++, $r2], 'TOTAL');
        foreach ($kol as $m) {
            $ws2->setCellValue([$c++, $r2], (float) ($d['totalRp'][$m] ?? 0));
        }
        $ws2->setCellValue([$c++, $r2], (float) $d['totalNilai']);
        $n2 = count($kep2);
        $ws2->getStyle('A1:' . $huruf($n2) . '1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $ws2->getStyle('A1:' . $huruf($n2) . '1')->getFill()->setFillType('solid')->getStartColor()->setRGB('162749');
        $ws2->getStyle('A' . $r2 . ':' . $huruf($n2) . $r2)->getFont()->setBold(true);
        $ws2->getStyle('D2:' . $huruf($n2) . $r2)->getNumberFormat()->setFormatCode('#,##0');
        $ws2->getColumnDimension('B')->setWidth(14);
        $ws2->getColumnDimension('C')->setWidth(36);
        for ($k = 4; $k <= $n2; $k++) {
            $ws2->getColumnDimension($huruf($k))->setWidth(16);
        }
        $ws2->freezePane('D2');
        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($buku) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($buku))->save('php://output');
        }, 'Rekap-Penjualan-' . $d['tahun'] . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ------------------------------------------------------------------

    /** Daftar sumber data: kunci => [label, tabel header, tabel item, kolom penghubung]. */
    private function daftarSumber(): array
    {
        $s = [];
        foreach (RumahJakarta::SEMUA as $k) {
            $s[$k] = [
                'label'  => 'Jakarta ' . $k,
                'grup'   => 'jakarta',
                'header' => (new (RumahJakarta::header($k)))->getTable(),
                'item'   => (new (RumahJakarta::item($k)))->getTable(),
                'fk'     => RumahJakarta::fk($k),
                'jenis'  => $k,
            ];
        }
        // order rumah DLC = transfer stok ke biMBA DLC, bukan penjualan: tidak ikut "Semua", tampil hanya bila dipilih sendiri
        if (isset($s['DLC'])) {
            $s['DLC']['opsional'] = true;
            $s['DLC']['label'] = 'Jakarta DLC (hanya bila dipilih)';
        }
        // rumah EBT / INV (inventaris kantor) / BSS bukan penjualan JKT, JKTP, LG: tidak ikut "Semua", tampil hanya bila dipilih sendiri
        foreach (['EBT', 'INV', 'BSS'] as $rumahLain) {
            if (isset($s[$rumahLain])) {
                $s[$rumahLain]['opsional'] = true;
                $s[$rumahLain]['label'] = 'Jakarta ' . $rumahLain . ' (hanya bila dipilih)';
            }
        }
        $s['LOG_AKTIF'] = ['label' => 'Logistik Vendor Aktif', 'grup' => 'logistik', 'header' => (new LogistikAktif)->getTable(), 'item' => (new LogistikAktifItem)->getTable(), 'fk' => 'logistik_aktif_id', 'jenis' => null];
        $s['LOG_PASIF'] = ['label' => 'Logistik Vendor Pasif', 'grup' => 'logistik', 'header' => (new LogistikPasif)->getTable(), 'item' => (new LogistikPasifItem)->getTable(), 'fk' => 'logistik_pasif_id', 'jenis' => null];

        // tampilan pecahan: hanya order SKU -SGN (Logistik Aktif + sisa yang belum di-Sync dari biMBA Shop); tidak ikut "Semua"
        $s['SGN'] = ['label' => 'Stokis Sragen (SGN) saja - Logistik Aktif + biMBA Shop', 'grup' => 'sgn', 'header' => (new LogistikAktif)->getTable(), 'item' => (new LogistikAktifItem)->getTable(), 'fk' => 'logistik_aktif_id', 'jenis' => null, 'opsional' => true, 'sgn' => true];

        $s['SHOP_PASIF'] = ['label' => 'Stokis Pasif (Semarang, Surabaya, Sragen, Yogyakarta) - biMBA Shop (hanya bila dipilih)', 'grup' => 'shop', 'header' => null, 'item' => 'bimbashop_orders', 'fk' => null, 'jenis' => null, 'shop' => 'pasif'];
        $s['SHOP_LG'] = ['label' => 'Logistik on-hold / cancel-request yang belum ada di tabel - biMBA Shop (mode Excel)', 'grup' => 'shop', 'header' => null, 'item' => 'bimbashop_orders', 'fk' => null, 'jenis' => null, 'shop' => 'lg'];

        return $s;
    }

    /**
     * Stokis Pasif dari biMBA Shop (SKU -SMG/-SBY/-SGN/-YYK). Dibaca per bagian kecil dan dihitung di PHP:
     * order yang sudah ada di tabel Jakarta/Logistik dilewati, tanggal bayar dari Kasdana (invoice ID{order_id}).
     */
    private function barisShop(int $tahun, int $dari, int $sampai, string $tanggal, string $status, string $fKategori, string $fJenis, string $fSub, string $fLabel, string $cari, string $jenisShop = 'pasif'): array
    {
        $hasil = ['rows' => [], 'tidakOrder' => 0, 'tidakQty' => 0];
        $modeLg = $jenisShop === 'lg';

        $baris = DB::table('bimbashop_orders')
            ->select('order_id', 'order_date', 'status', 'payment_method', 'item_sku', 'item_name', 'item_price', 'item_qty', 'billing_first_name', 'billing_last_name', 'billing_company')
            ->where(function ($x) use ($modeLg) {
                if ($modeLg) {
                    $x->where('item_sku', 'like', '%-LG%');
                    return;
                }
                foreach (($this->kodePasif ?: self::KODE_SHOP) as $k) {
                    $x->orWhere('item_sku', 'like', "%-{$k}%");
                }
            })
            ->get();
        if ($baris->isEmpty()) {
            return $hasil;
        }

        $ids = $baris->pluck('order_id')->map(fn ($v) => (string) $v)->unique()->values()->all();

        // sudah ada di tabel Jakarta / Logistik -> jangan dihitung dua kali
        $ada = [];
        foreach (array_chunk($ids, 500) as $potong) {
            foreach (['jakarta_aktif', 'jakarta_pasif', 'logistik_aktif', 'logistik_pasif'] as $tb) {
                foreach (DB::table($tb)->whereIn('id_pesan', $potong)->pluck('id_pesan') as $v) {
                    $ada[(string) $v] = true;
                }
            }
        }

        // tanggal bayar dari Kasdana
        $bayar = [];
        if ($tanggal !== 'pesan' || ! $modeLg) {
            foreach (array_chunk($ids, 500) as $potong) {
                $inv = array_map(fn ($v) => 'ID' . $v, $potong);
                $kas = DB::table('casdana_transactions')
                    ->whereIn('invoice_number', $inv)
                    ->whereRaw("UPPER(TRIM(COALESCE(status,''))) IN ('SETTLED','SUCCESS')")
                    ->get(['invoice_number', 'payment_date']);
                foreach ($kas as $k) {
                    $id = substr((string) $k->invoice_number, 2);
                    if ($k->payment_date && (! isset($bayar[$id]) || $k->payment_date > $bayar[$id])) {
                        $bayar[$id] = $k->payment_date;
                    }
                }
            }
        }

        // isi / kategori / jenis dari Master Produk (per label)
        $produk = [];
        foreach (DB::table('products')->get(['label', 'isi', 'kategori', 'jenis', 'sub_kategori']) as $p) {
            $lb = trim((string) $p->label);
            if ($lb !== '' && ! isset($produk[$lb])) {
                $produk[$lb] = $p;
            }
        }

        $agg = [];
        $tdkOrder = [];
        foreach ($baris as $b) {
            $oid = (string) $b->order_id;
            if (isset($ada[$oid])) {
                continue;
            }
            if ($modeLg) {
                // hanya order belum dibayar yang belum masuk tabel Logistik (on-hold / cancel-request)
                if (! in_array(strtolower(trim((string) $b->status)), ['on-hold', 'cancel-request'], true)) {
                    continue;
                }
                // transfer Stokis Jakarta Aktif / Pasif tetap tidak dihitung
                $teks = strtolower(trim($b->billing_first_name . ' ' . $b->billing_last_name . ' ' . $b->billing_company));
                if (str_contains($teks, 'jakarta pasif') || str_contains($teks, 'jakarta aktif')) {
                    continue;
                }
            }
            $sku = trim((string) $b->item_sku);
            $lbl = explode('-', $sku)[0];
            $pr = $produk[$lbl] ?? null;

            if ($fKategori !== '' && (string) ($pr->kategori ?? '') !== $fKategori) {
                continue;
            }
            if ($fJenis !== '' && (string) ($pr->jenis ?? '') !== $fJenis) {
                continue;
            }
            if ($fSub !== '' && (string) ($pr->sub_kategori ?? '') !== $fSub) {
                continue;
            }
            if ($fLabel !== '' && ! ($lbl === $fLabel || $sku === $fLabel || stripos($sku, $fLabel . '-') === 0)) {
                continue;
            }
            if ($cari !== '' && stripos($lbl, $cari) === false && stripos($sku, $cari) === false && stripos((string) $b->item_name, $cari) === false) {
                continue;
            }

            $tgl = $tanggal === 'pesan' ? $b->order_date : ($bayar[$oid] ?? $b->order_date);
            if (! $tgl) {
                continue;
            }
            $ts = strtotime((string) $tgl);
            if ((int) date('Y', $ts) !== $tahun) {
                continue;
            }
            $bln = (int) date('n', $ts);
            if ($bln < $dari || $bln > $sampai) {
                continue;
            }
            if ($this->batasTgl !== null && date('Y-m-d', $ts) > $this->batasTgl) {
                continue;
            }
            if ($this->batasAwal !== null && date('Y-m-d', $ts) < $this->batasAwal) {
                continue;
            }

            $qty = (int) $b->item_qty;
            $isi = max(1, (int) ($pr->isi ?? 1));

            if (! $modeLg && $status === 'dibayar') {
                $stNorm = str_replace(['_', ' '], '-', preg_replace('/^wc-/', '', strtolower(trim((string) $b->status))));
                $stNorm = $stNorm === 'onhold' ? 'on-hold' : $stNorm;
                $metode = strtolower(trim((string) $b->payment_method));
                // daftar putih status + metode bayar; lunaz_payment_gateway harus sudah SETTLED/SUCCESS di Kasdana
                $ditolak = ! in_array($stNorm, self::STATUS_MASUK, true)
                    || ($metode !== '' && ! in_array($metode, self::METODE_MASUK, true))
                    || ($metode === 'lunaz_payment_gateway' && ! isset($bayar[$oid]));
                if ($ditolak) {
                    $tdkOrder[$oid] = true;
                    $hasil['tidakQty'] += $qty * $isi;
                    continue;
                }
            }

            if ($this->perStokis) {
                $namaStokis = trim((string) $b->billing_company) !== '' ? trim((string) $b->billing_company) : trim($b->billing_first_name . ' ' . $b->billing_last_name);
                $kunci = mb_strtoupper($namaStokis) . '|' . $bln;
                if (! isset($agg[$kunci])) {
                    $agg[$kunci] = (object) [
                        'lbl' => $namaStokis, 'sku' => '', 'nama' => trim((string) $b->billing_last_name),
                        'kategori' => '', 'jenis' => '', 'bln' => $bln, 'qty' => 0, 'rp' => 0.0, 'ids' => [], 'jml_order' => 0,
                    ];
                }
                $agg[$kunci]->ids[$oid] = true;
                $agg[$kunci]->jml_order = count($agg[$kunci]->ids);
                $agg[$kunci]->qty += $qty * $isi;
                $agg[$kunci]->rp += (float) $b->item_price * $qty;
                continue;
            }
            $kunci = $lbl . '|' . $sku . '|' . $bln;
            if (! isset($agg[$kunci])) {
                $agg[$kunci] = (object) [
                    'lbl' => $lbl, 'sku' => $sku, 'nama' => (string) $b->item_name,
                    'kategori' => (string) ($pr->kategori ?? ''), 'jenis' => (string) ($pr->jenis ?? ''),
                    'bln' => $bln, 'qty' => 0, 'rp' => 0.0,
                ];
            }
            $agg[$kunci]->qty += $qty * $isi;
            $agg[$kunci]->rp += (float) $b->item_price * $qty;
        }

        $hasil['rows'] = array_values($agg);
        $hasil['tidakOrder'] = count($tdkOrder);

        return $hasil;
    }

    private function olahRekap(Request $request): array
    {
        $namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        $tahun = (int) $request->get('tahun', now()->year);
        $dari = max(1, min(12, (int) $request->get('dari', 1)));
        $sampai = max(1, min(12, (int) $request->get('sampai', 12)));
        if ($sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        // "Bulan" = cek satu bulan saja (menimpa Dari / Sampai)
        $bulanSatu = (int) $request->get('bulan', 0);
        if ($bulanSatu >= 1 && $bulanSatu <= 12) {
            $dari = $sampai = $bulanSatu;
        }
        $fKategori = trim((string) $request->get('kategori', ''));
        $fJenis = trim((string) $request->get('jenis', ''));
        $fSub = trim((string) $request->get('sub_kategori', ''));
        $fLabel = trim((string) $request->get('label', ''));
        $pilih = (string) $request->get('sumber', '');
        // status: dibayar (default) | semua | excel (dibayar + order Logistik on-hold/cancel-request yang hanya ada di Shop, seperti Excel stok)
        $modeExcel = $request->get('status') === 'excel';
        $status = $request->get('status') === 'semua' ? 'semua' : 'dibayar';
        $tanggal = $request->get('tanggal') === 'pesan' ? 'pesan' : 'bayar';
        $cari = trim((string) $request->get('cari', ''));
        $sampaiTgl = trim((string) $request->get('sampai_tgl', ''));
        $this->batasTgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampaiTgl) ? $sampaiTgl : null;
        if ($this->batasTgl === null) {
            $sampaiTgl = '';
        }
        // Dari tanggal - Sampai tanggal (satu tahun): menimpa Tahun / Dari / Sampai bulan
        $dariTgl = trim((string) $request->get('dari_tgl', ''));
        $this->batasAwal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dariTgl) && strtotime($dariTgl) !== false ? $dariTgl : null;
        if ($this->batasAwal === null) {
            $dariTgl = '';
            // hanya "sampai tanggal" yang diisi: hitung dari 1 Januari tahun itu sampai tanggal tersebut
            if ($this->batasTgl !== null && strtotime($this->batasTgl) !== false) {
                $tahun = (int) substr($this->batasTgl, 0, 4);
                $dari = 1;
                $sampai = (int) substr($this->batasTgl, 5, 2);
                $bulanSatu = 0;
            }
        } else {
            if ($this->batasTgl !== null && $this->batasTgl < $this->batasAwal) {
                [$this->batasAwal, $this->batasTgl] = [$this->batasTgl, $this->batasAwal];
                $dariTgl = $this->batasAwal;
                $sampaiTgl = $this->batasTgl;
            }
            $tahun = (int) substr($this->batasAwal, 0, 4);
            $dari = (int) substr($this->batasAwal, 5, 2);
            $bulanSatu = 0;
            if ($this->batasTgl !== null && (int) substr($this->batasTgl, 0, 4) === $tahun) {
                $sampai = (int) substr($this->batasTgl, 5, 2);
            } else {
                $sampai = 12;
                $this->batasTgl = null;
                $sampaiTgl = '';
            }
        }

        $kp = $request->get('pasif_kode', []);
        $kp = is_array($kp) ? $kp : explode(',', (string) $kp);
        $kp[] = 'SGN'; // Stokis Pasif Sragen (SGN) selalu ikut rekap, seperti Global Stok
        $this->kodePasif = array_values(array_intersect(self::KODE_SHOP, array_map(fn ($v) => strtoupper(trim((string) $v)), $kp)));
        if ($pilih === 'SGN') {
            $this->kodePasif = ['SGN'];
        }

        $semua = $this->daftarSumber();
        $dipakai = [];
        foreach ($semua as $kunci => $def) {
            // sumber biMBA Shop langsung tidak ikut "Semua" (Excel tidak memuatnya); tampil hanya bila dipilih sendiri
            if (! empty($def['shop'])) {
                $ikut = $pilih === $kunci
                    || ($def['shop'] === 'lg' && $modeExcel && in_array($pilih, ['', 'logistik'], true))
                    || ($def['shop'] === 'pasif' && $this->kodePasif !== [] && in_array($pilih, ['', 'logistik'], true))
                    || ($def['shop'] === 'pasif' && $pilih === 'SGN');
                if ($ikut) {
                    $dipakai[$kunci] = $def;
                }
                continue;
            }
            if (! empty($def['opsional'])) {
                if ($pilih === $kunci) {
                    $dipakai[$kunci] = $def;
                }
                continue;
            }
            if ($pilih === '' || $pilih === $kunci || $pilih === $def['grup']) {
                $dipakai[$kunci] = $def;
            }
        }
        // order lama DLC/EBT/INV/BSS yang terlanjur ada di jakarta_pasif ikut dihitung saat rumah itu dipilih
        $jenisPasif = null;
        if (in_array($pilih, ['DLC', 'EBT', 'INV', 'BSS'], true)) {
            $dipakai['JKTP'] = $semua['JKTP'];
            $jenisPasif = $pilih;
        } elseif ($pilih === 'JKTP') {
            $jenisPasif = 'JKTP';
        }
        $namaSumber = $pilih === '' ? 'Jakarta + Logistik'
            : ($pilih === 'jakarta' ? 'Jakarta (semua rumah)' : ($pilih === 'logistik' ? 'Logistik (semua vendor)' : ($semua[$pilih]['label'] ?? $pilih)));

        $tgl = $tanggal === 'pesan' ? 'h.tgl_pesan' : 'COALESCE(h.payment_date, h.tgl_pesan)';
        $bayarSql = "(UPPER(TRIM(COALESCE(h.status_pembayaran,''))) IN ('" . implode("','", self::STATUS_BAYAR) . "')"
            . " AND " . $this->sqlStatusNorm('h.status_pesan') . " IN ('" . implode("','", self::STATUS_MASUK) . "')"
            // metode bayar di biMBA Shop harus termasuk daftar putih (order tanpa data Shop / metode kosong tidak ditolak)
            . " AND NOT EXISTS (SELECT 1 FROM bimbashop_orders sh WHERE sh.order_id = h.id_pesan AND TRIM(COALESCE(sh.payment_method,'')) <> ''"
            . " AND LOWER(TRIM(sh.payment_method)) NOT IN ('" . implode("','", self::METODE_MASUK) . "')))";

        $kunciSql = "COALESCE(NULLIF(TRIM(i.label),''), i.sku)";
        $rpSql = 'COALESCE(i.subtotal, i.qty * i.harga, 0)';
        // qty dikali Isi dari Master Produk (mis. B1A isi 5, modul tertentu isi 1); produk tanpa isi dihitung 1
        $isiSql = 'GREATEST(COALESCE(NULLIF(p.isi, 0), 1), 1)';

        $produk = [];
        $tidakOrder = 0;
        $tidakQty = 0;

        foreach ($dipakai as $kunci => $def) {
            // Stokis Pasif (SMG/SBY/SGN/YYK): dibaca langsung dari biMBA Shop, dihitung di PHP agar ringan
            if (! empty($def['shop'])) {
                $hs = $this->barisShop($tahun, $dari, $sampai, $tanggal, $status, $fKategori, $fJenis, $fSub, $fLabel, $cari, (string) $def['shop']);
                $rows = $hs['rows'];
                $tidakOrder += $hs['tidakOrder'];
                $tidakQty += $hs['tidakQty'];
            } else {
            $q = DB::table($def['item'] . ' as i')
                ->join($def['header'] . ' as h', 'h.id', '=', 'i.' . $def['fk'])
                ->leftJoin('products as p', 'p.id', '=', 'i.product_id')
                ->whereRaw("YEAR($tgl) = ?", [$tahun])
                ->whereRaw("MONTH($tgl) BETWEEN ? AND ?", [$dari, $sampai]);
            if ($this->batasTgl !== null) {
                $q->whereRaw("DATE($tgl) <= ?", [$this->batasTgl]);
            }
            if ($this->batasAwal !== null) {
                $q->whereRaw("DATE($tgl) >= ?", [$this->batasAwal]);
            }

            // jakarta_pasif memuat JKTP dan order lama DLC/EBT/INV/BSS: pisahkan menurut kolom jenis bila rumah dipilih
            if ($def['jenis'] === 'JKTP' && $jenisPasif !== null) {
                $q->where(function ($x) use ($jenisPasif) {
                    $x->where('h.jenis', $jenisPasif);
                    if ($jenisPasif === 'JKTP') {
                        $x->orWhereNull('h.jenis');
                    }
                });
            }
            // order wallet/other ber-SKU stokis (-SRG1, -TNG3, -SMG, dst.) masuk jakarta_pasif lewat jalur "tanpa rumah Jakarta" dan
            // berlabel sama dengan produk Jakarta; Global Stok hanya menghitung SKU rumah JKT / JKTP / LG, jadi SKU stokis tidak ikut
            if ($def['jenis'] === 'JKTP') {
                $q->whereRaw("i.sku NOT REGEXP '-(" . implode('|', self::KODE_STOKIS) . ")\$'");
            }
            // SGN yang sudah tersimpan di Logistik Aktif dihitung dari tabel Logistik; sumber Shop melewati order yang sudah ada di tabel,
            // jadi tidak terhitung dua kali
            if (! empty($def['sgn'])) {
                $q->whereRaw("i.sku REGEXP '-SGN\$'");
            }
            if (! empty($def['tanpa_onhold'])) {
                $q->whereRaw("LOWER(TRIM(COALESCE(h.status_pesan,''))) NOT IN ('on-hold','on_hold','onhold','on hold','cancel-request','pending','pending payment')");
            }
            // order Nama Unit "Stokis Jakarta Aktif / Pasif" (di Jakarta maupun Logistik) hanya transfer stok gudang, bukan penjualan
            $q->whereRaw("LOWER(TRIM(COALESCE(h.nama_unit,''))) NOT LIKE 'stokis jakarta aktif%'")
              ->whereRaw("LOWER(TRIM(COALESCE(h.nama_unit,''))) NOT LIKE 'stokis jakarta pasif%'");
            if ($fKategori !== '') {
                $q->where('p.kategori', $fKategori);
            }
            if ($fJenis !== '') {
                $q->where('p.jenis', $fJenis);
            }
            if ($fSub !== '') {
                $q->where('p.sub_kategori', $fSub);
            }
            if ($fLabel !== '') {
                $q->where(function ($x) use ($fLabel) {
                    $x->where('i.label', $fLabel)->orWhere('i.sku', $fLabel)->orWhere('i.sku', 'like', $fLabel . '-%');
                });
            }
            if ($cari !== '') {
                $q->where(function ($x) use ($cari) {
                    $x->where('i.label', 'like', "%$cari%")->orWhere('i.sku', 'like', "%$cari%")->orWhere('i.nama_produk', 'like', "%$cari%");
                });
            }

            // order yang tidak dihitung (belum bayar / batal / refund)
            if ($status === 'dibayar') {
                $tdk = (clone $q)->whereRaw("NOT $bayarSql")
                    ->selectRaw("COUNT(DISTINCT h.id) as n, COALESCE(SUM(i.qty * $isiSql),0) as qty")->first();
                $tidakOrder += (int) ($tdk->n ?? 0);
                $tidakQty += (int) ($tdk->qty ?? 0);
                $q->whereRaw($bayarSql);
            }

            if ($this->perStokis) {
                // per Stokis: kelompok = Nama Unit (cadangan: perusahaan penagihan), keterangan = No Cab
                $stokisSql = "COALESCE(NULLIF(TRIM(h.nama_unit),''), NULLIF(TRIM(h.billing_company),''), '(tanpa nama unit)')";
                $rows = $q->selectRaw("$stokisSql as lbl, '' as sku, MAX(NULLIF(TRIM(h.billing_last_name),'')) as nama, '' as kategori, '' as jenis, MONTH($tgl) as bln, SUM(i.qty * $isiSql) as qty, SUM($rpSql) as rp, COUNT(DISTINCT h.id) as jml_order")
                    ->groupByRaw('lbl, bln')
                    ->get();
            } else {
            $rows = $q->selectRaw("i.label as lbl, i.sku as sku, MAX(i.nama_produk) as nama, MAX(p.kategori) as kategori, MAX(p.jenis) as jenis, MONTH($tgl) as bln, SUM(i.qty * $isiSql) as qty, SUM($rpSql) as rp")
                ->groupByRaw('i.label, i.sku, bln')
                ->get();
            }
            }

            foreach ($rows as $r) {
                $kode = trim((string) $r->lbl) !== '' ? trim((string) $r->lbl) : trim((string) $r->sku);
                if ($kode === '') {
                    $kode = $this->perStokis ? '(tanpa nama unit)' : '(tanpa label)';
                }
                // per Stokis: huruf besar/kecil dianggap sama (nama yang sama dari tabel Jakarta dan Logistik digabung)
                $kunciP = $this->perStokis ? mb_strtoupper($kode) : $kode;
                $p = &$produk[$kunciP];
                if (! isset($p)) {
                    $p = ['label' => $kode, 'nama' => (string) $r->nama, 'kategori' => (string) $r->kategori, 'jenis' => (string) $r->jenis, 'bulan' => [], 'rp' => [], 'ord' => []];
                }
                $m = (int) $r->bln;
                if ($this->perStokis) {
                    $p['ord'][$m] = ($p['ord'][$m] ?? 0) + (int) ($r->jml_order ?? 0);
                }
                $p['bulan'][$m] = ($p['bulan'][$m] ?? 0) + (int) $r->qty;
                $p['rp'][$m] = ($p['rp'][$m] ?? 0) + (float) $r->rp;
                if ($p['nama'] === '' && $r->nama) {
                    $p['nama'] = (string) $r->nama;
                }
                if ($p['kategori'] === '' && $r->kategori) {
                    $p['kategori'] = (string) $r->kategori;
                }
                if ($p['jenis'] === '' && $r->jenis) {
                    $p['jenis'] = (string) $r->jenis;
                }
                unset($p);
            }
        }

        // mode Excel: pemakaian Staterkit (diisi manual) ikut dijumlahkan ke qty produk, seperti TOTAL JUAL di Excel
        if (! $this->perStokis && $modeExcel && in_array($pilih, ['', 'jakarta'], true) && Schema::hasTable('rekap_staterkit')) {
            $sk = DB::table('rekap_staterkit')->where('tahun', $tahun)->whereBetween('bulan', [$dari, $sampai])->get();
            if ($sk->isNotEmpty()) {
                $prod = Product::whereIn('label', $sk->pluck('label')->unique()->all())->get()->keyBy('label');
                $kunciAda = [];
                foreach (array_keys($produk) as $kk) {
                    $kunciAda[mb_strtoupper((string) $kk)] = $kk;
                }
                foreach ($sk as $r) {
                    $lbl = trim((string) $r->label);
                    $pr = $prod->get($lbl);
                    if ($fLabel !== '' && mb_strtoupper($lbl) !== mb_strtoupper($fLabel)) {
                        continue;
                    }
                    if ($cari !== '' && stripos($lbl . ' ' . ($pr->nama_produk ?? ''), $cari) === false) {
                        continue;
                    }
                    if (($fKategori !== '' && ($pr->kategori ?? '') !== $fKategori)
                        || ($fJenis !== '' && ($pr->jenis ?? '') !== $fJenis)
                        || ($fSub !== '' && ($pr->sub_kategori ?? '') !== $fSub)) {
                        continue;
                    }
                    $kode = $kunciAda[mb_strtoupper($lbl)] ?? $lbl;
                    $kunciAda[mb_strtoupper($lbl)] = $kode;
                    if (! isset($produk[$kode])) {
                        $produk[$kode] = ['label' => $kode, 'nama' => (string) ($pr->nama_produk ?? ''), 'kategori' => (string) ($pr->kategori ?? ''), 'jenis' => (string) ($pr->jenis ?? ''), 'bulan' => [], 'rp' => []];
                    }
                    $produk[$kode]['bulan'][(int) $r->bulan] = ($produk[$kode]['bulan'][(int) $r->bulan] ?? 0) + (int) $r->qty;
                }
            }
        }

        $jumlahBulan = $sampai - $dari + 1;
        $kolBulan = range($dari, $sampai);
        $baris = [];
        $totalBulan = array_fill_keys($kolBulan, 0);
        $totalRp = array_fill_keys($kolBulan, 0.0);

        foreach ($produk as $p) {
            $total = 0;
            $nilai = 0.0;
            $p['jml_order'] = 0;
            foreach ($kolBulan as $m) {
                $p['jml_order'] += (int) ($p['ord'][$m] ?? 0);
                $total += (int) ($p['bulan'][$m] ?? 0);
                $nilai += (float) ($p['rp'][$m] ?? 0);
                $totalBulan[$m] += (int) ($p['bulan'][$m] ?? 0);
                $totalRp[$m] += (float) ($p['rp'][$m] ?? 0);
            }
            if ($total === 0 && $nilai == 0) {
                continue;
            }
            $p['total'] = $total;
            $p['nilai'] = $nilai;
            $p['rata'] = $total / $jumlahBulan;
            $p['rp_rata'] = $nilai / $jumlahBulan;
            $baris[] = $p;
        }
        if ($this->perStokis) {
            // stokis dengan penjualan terbesar di atas
            usort($baris, fn ($a, $b) => [$b['total'], $a['label']] <=> [$a['total'], $b['label']]);
        } else {
            usort($baris, fn ($a, $b) => strnatcasecmp($a['label'], $b['label']));
        }

        $totalNilai = array_sum($totalRp);
        $labelTotal = (($dari === 1 && $sampai === 12) ? '' : ($dari === $sampai ? $namaBulan[$dari] : $namaBulan[$dari] . ' - ' . $namaBulan[$sampai]) . ' ') . $tahun;

        if ($this->batasAwal !== null) {
            $labelTotal = date('d/m/Y', strtotime($this->batasAwal)) . ' - '
                . ($this->batasTgl !== null ? date('d/m/Y', strtotime($this->batasTgl)) : '31/12/' . $tahun);
        }

        // daftar tahun untuk dropdown: dari tahun terkecil di data sampai tahun ini
        $tahunList = range(now()->year, max(2024, now()->year - 3));
        if (! in_array($tahun, $tahunList, true)) {
            $tahunList[] = $tahun;
            rsort($tahunList);
        }

        $kategoriList = Product::whereNotNull('kategori')->where('kategori', '!=', '')->distinct()->orderBy('kategori')->pluck('kategori');
        $jenisList = Product::whereNotNull('jenis')->where('jenis', '!=', '')
            ->when($fKategori !== '', fn ($q) => $q->where('kategori', $fKategori))->distinct()->orderBy('jenis')->pluck('jenis');
        $subList = Product::whereNotNull('sub_kategori')->where('sub_kategori', '!=', '')
            ->when($fKategori !== '', fn ($q) => $q->where('kategori', $fKategori))->distinct()->orderBy('sub_kategori')->pluck('sub_kategori');

        return [
            'baris'       => $baris,
            'bulanSatu'   => $bulanSatu >= 1 && $bulanSatu <= 12 ? $bulanSatu : 0,
            'kategoriList' => $kategoriList,
            'jenisList'   => $jenisList,
            'subList'     => $subList,
            'fKategori'   => $fKategori,
            'fJenis'      => $fJenis,
            'fSub'        => $fSub,
            'fLabel'      => $fLabel,
            'tahun'       => $tahun,
            'tahunList'   => $tahunList,
            'dari'        => $dari,
            'sampai'      => $sampai,
            'sumber'      => $pilih,
            'sumberList'  => $semua,
            'namaSumber'  => $namaSumber,
            'status'      => $status,
            'statusPilih' => $modeExcel ? 'excel' : $status,
            'sampaiTgl' => $sampaiTgl,
            'dariTgl'     => $dariTgl,
            'kodePasif'   => $this->kodePasif,
            'tanggal'     => $tanggal,
            'cari'        => $cari,
            'namaBulan'   => $namaBulan,
            'kolBulan'    => $kolBulan,
            'jumlahBulan' => $jumlahBulan,
            'totalBulan'  => $totalBulan,
            'totalRp'     => $totalRp,
            'totalNilai'  => $totalNilai,
            'jumlahRata'  => array_sum($totalBulan) / $jumlahBulan,
            'totalRpRata' => $totalNilai / $jumlahBulan,
            'labelTotal'  => $labelTotal,
            'tidakOrder'  => $tidakOrder,
            'tidakQty'    => $tidakQty,
            'perStokis'   => $this->perStokis,
            'totalOrder'  => array_sum(array_column($baris, 'jml_order')),
        ];
    }
}
