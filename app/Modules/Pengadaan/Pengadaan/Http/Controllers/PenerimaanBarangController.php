<?php

namespace App\Modules\Pengadaan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Models\Product;
use App\Modules\Pengadaan\Models\PenerimaanBarang;
use App\Modules\Pengadaan\Models\PenerimaanBarangLog;
use App\Modules\Pengadaan\Services\PenerimaanImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Penerimaan barang (import Excel MBA + Majalah) dan rekap saldo per bulan. */
class PenerimaanBarangController extends Controller
{
    private function izin(): void
    {
        abort_unless(Auth::check() && Auth::user()->hasModule('suplier'), 403);
    }

    private function daftarTahun(): array
    {
        $tahun = PenerimaanBarang::query()->selectRaw('YEAR(tanggal) as t')->distinct()->orderByDesc('t')->pluck('t')->map(fn ($t) => (int) $t)->all();
        if (! in_array((int) date('Y'), $tahun, true)) {
            array_unshift($tahun, (int) date('Y'));
        }

        return $tahun;
    }

    /** Daftar penerimaan + form import. */
    public function index(Request $request)
    {
        $this->izin();

        $q = PenerimaanBarang::query()->with('logTerakhir.user')->withCount('logs')->orderByDesc('tanggal')->orderByDesc('id');
        if (in_array($request->get('sumber'), ['mba', 'majalah'], true)) {
            $q->where('sumber', $request->get('sumber'));
        }
        if ($request->filled('tahun')) {
            $q->whereYear('tanggal', (int) $request->get('tahun'));
        }
        if ($request->filled('bulan')) {
            $q->whereMonth('tanggal', (int) $request->get('bulan'));
        }
        if ($request->filled('supplier')) {
            $q->where('supplier', $request->get('supplier'));
        }
        if ($request->filled('label')) {
            $q->where('label', 'like', '%' . trim($request->get('label')) . '%');
        }
        if ($request->filled('nama')) {
            // Nama barang: dari Excel (bila ada) atau dari nama produk Master lewat Label
            $n = '%' . trim($request->get('nama')) . '%';
            $labelCocok = Product::where('name', 'like', $n)->whereNotNull('label')->pluck('label');
            $q->where(fn ($w) => $w->where('nama_barang', 'like', $n)->orWhereIn('label', $labelCocok));
        }
        if ($request->filled('cari')) {
            $c = '%' . trim($request->get('cari')) . '%';
            $q->where(fn ($w) => $w->where('label', 'like', $c)->orWhere('nama_barang', 'like', $c)->orWhere('no_faktur', 'like', $c)->orWhere('keterangan', 'like', $c));
        }

        $perPage = (int) $request->get('per_page', 50);
        $perPage = in_array($perPage, [50, 100, 200, 300, 500, 1000], true) ? $perPage : 50;
        $rows = $q->paginate($perPage)->withQueryString();

        // Nama produk dari Master bila di Excel kosong
        $nama = Product::whereIn('label', $rows->pluck('label')->unique())->pluck('name', 'label')
            ->mapWithKeys(fn ($v, $k) => [strtoupper(trim((string) $k)) => $v]);

        return view('pengadaan::penerimaan.index', [
            'rows'      => $rows,
            'namaMaster' => $nama,
            'tahunList' => $this->daftarTahun(),
            'supplierList' => PenerimaanBarang::query()->whereNotNull('supplier')->where('supplier', '!=', '')->distinct()->orderBy('supplier')->pluck('supplier'),
            'total'     => PenerimaanBarang::count(),
        ]);
    }

    /** Import file Excel (hanya sheet Penerimaan MBA dan Penerimaan Majalah). */
    public function import(Request $request, PenerimaanImporter $importer)
    {
        $this->izin();

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ], [
            'file.required' => 'Pilih file Excel dulu.',
            'file.mimes'    => 'File harus berformat Excel (xlsx atau xls).',
            'file.max'      => 'Ukuran file maksimal 20 MB.',
        ]);

        @set_time_limit(180);

        try {
            $hasil = $importer->import($request->file('file')->getRealPath(), Auth::id());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $pesan = 'Import selesai: <b>' . $hasil['total_baru'] . '</b> baris baru tersimpan.';
        foreach ($hasil['sheet'] as $nama => $h) {
            $pesan .= '<br>&bull; ' . e($nama) . ': ' . $h['baru'] . ' baru';
            if ($h['dobel']) {
                $pesan .= ', ' . $h['dobel'] . ' sudah ada (dilewati)';
            }
            if ($h['kosong']) {
                $pesan .= ', ' . $h['kosong'] . ' baris tidak lengkap (dilewati)';
            }
        }

        return redirect()->route('penerimaan-barang.index')->with('success', $pesan);
    }

    /** Form edit satu baris penerimaan + riwayat perubahannya. */
    public function edit(int $id)
    {
        $this->izin();

        return view('pengadaan::penerimaan.edit', [
            'r'     => PenerimaanBarang::findOrFail($id),
            'logs'  => PenerimaanBarangLog::with('user')->where('penerimaan_barang_id', $id)->latest('id')->get(),
            'namaMaster' => Product::where('label', PenerimaanBarang::findOrFail($id)->label)->value('name'),
        ]);
    }

    /** Simpan edit; setiap perubahan dicatat (apa yang berubah + alasan). */
    public function update(Request $request, int $id)
    {
        $this->izin();
        $r = PenerimaanBarang::findOrFail($id);

        $data = $request->validate([
            'tanggal'     => ['required', 'date'],
            'no_faktur'   => ['nullable', 'string', 'max:80'],
            'supplier'    => ['nullable', 'string', 'max:150'],
            'label'       => ['required', 'string', 'max:80'],
            'nama_barang' => ['nullable', 'string', 'max:255'],
            'jumlah'      => ['required', 'integer'],
            'keterangan'  => ['nullable', 'string', 'max:2000'],
            'alasan'      => ['required', 'string', 'max:500'],
        ], [
            'alasan.required' => 'Isi keterangan perubahan (alasan mengubah data ini).',
            'jumlah.integer'  => 'Jumlah harus angka bulat.',
        ]);

        $nama = [
            'tanggal' => 'Tanggal', 'no_faktur' => 'No Faktur', 'supplier' => 'Supplier', 'label' => 'Label',
            'nama_barang' => 'Nama Barang', 'jumlah' => 'Jumlah', 'keterangan' => 'Keterangan',
        ];
        $baru = [];
        foreach (array_keys($nama) as $k) {
            $v = isset($data[$k]) ? trim((string) $data[$k]) : '';
            $baru[$k] = $v === '' ? null : $v;
        }
        $baru['jumlah'] = (int) $data['jumlah'];

        $ubah = [];
        foreach ($nama as $k => $judul) {
            $lama = $k === 'tanggal' ? $r->tanggal->format('Y-m-d') : $r->{$k};
            $now  = $baru[$k];
            if ((string) $lama === (string) $now) {
                continue;
            }
            $tampil = fn ($x) => ($x === null || $x === '') ? '(kosong)' : ($k === 'tanggal' ? \Carbon\Carbon::parse($x)->format('d/m/Y') : (string) $x);
            $ubah[] = "{$judul}: " . $tampil($lama) . ' → ' . $tampil($now);
        }
        if (! $ubah) {
            return back()->withInput()->with('error', 'Tidak ada data yang diubah.');
        }

        DB::transaction(function () use ($r, $baru, $ubah, $data) {
            $r->update($baru + ['batal' => $baru['keterangan'] !== null && stripos($baru['keterangan'], 'cancel') === 0]);
            PenerimaanBarangLog::create([
                'penerimaan_barang_id' => $r->id,
                'user_id'   => Auth::id(),
                'perubahan' => implode("\n", $ubah),
                'alasan'    => trim($data['alasan']),
            ]);
        });

        return redirect()->route('penerimaan-barang.edit', $r->id)->with('success', 'Perubahan tersimpan dan dicatat di riwayat.');
    }

    public function hapus(int $id)
    {
        $this->izin();
        PenerimaanBarang::findOrFail($id)->delete();

        return back()->with('success', 'Baris penerimaan dihapus.');
    }

    /** Rekap saldo penerimaan per produk, kolom Januari sampai Desember untuk satu tahun. */
    public function rekap(Request $request)
    {
        $this->izin();

        return view('pengadaan::penerimaan.rekap', $this->olahRekap($request));
    }

    /** Unduh rekap (filter yang sedang tampil ikut terbawa) sebagai PDF. */
    public function rekapPdf(Request $request)
    {
        $this->izin();

        // PDF ribuan baris butuh memori dan waktu lebih (hosting bersama sering membatasi)
        @ini_set('memory_limit', '768M');
        @set_time_limit(240);

        // Error fatal (memori/waktu habis) tidak bisa ditangkap try/catch: tampilkan pesannya lewat shutdown
        register_shutdown_function(function () {
            $e = error_get_last();
            if ($e && in_array($e['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                if (! headers_sent()) {
                    http_response_code(500);
                    header('Content-Type: text/plain; charset=UTF-8');
                }
                echo 'PDF gagal dibuat (server): ' . $e['message'];
            }
        });

        try {
            $data = $this->olahRekap($request);
            // PDF memuat semua produk hasil filter dari Master Product (termasuk yang belum ada penerimaannya, tampil "-").
            // Untuk hanya yang ada penerimaan, centang "Sembunyikan produk yang tidak ada penerimaan".
            $data['pdfTanpaKosong'] = false;

            return \Barryvdh\DomPDF\Facade\Pdf::loadView('pengadaan::penerimaan.pdf_rekap', $data)
                ->setPaper('a4', 'landscape')
                ->setOptions(['enable_php' => true, 'isPhpEnabled' => true, 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true, 'dpi' => 72])
                ->stream('Rekap-Saldo-Penerimaan.pdf');
        } catch (\Throwable $e) {
            report($e);

            // Tampilkan penyebabnya (halaman ini hanya untuk pengguna yang berizin) supaya mudah diperbaiki
            return response('PDF gagal dibuat: ' . $e->getMessage() . ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']', 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
    }

    /** Unduh rekap sebagai Excel (.xlsx). */
    public function rekapExcel(Request $request)
    {
        $this->izin();

        if (! class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            return back()->with('error', 'Pembuat Excel belum terpasang (paket maatwebsite/excel / phpoffice/phpspreadsheet).');
        }

        $d = $this->olahRekap($request);
        $kol = range($d['dari'], $d['sampai']);
        $namaBln = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $labelTotal = ($d['dari'] === 1 && $d['sampai'] === 12) ? (string) $d['tahun']
            : ($d['dari'] === $d['sampai'] ? $namaBln[$d['dari']] : $namaBln[$d['dari']] . ' - ' . $namaBln[$d['sampai']]) . ' ' . $d['tahun'];

        $buku = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ws = $buku->getActiveSheet();
        $ws->setTitle('Rekap Saldo');
        $ws->setCellValue('A1', 'biMBA-AIUEO Logistik');
        $ws->setCellValue('A2', 'Rekap Saldo Penerimaan ' . $labelTotal);
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('E85D2A');
        $ws->getStyle('A2')->getFont()->setBold(true)->setSize(14);

        // Kolom ringkasan mengikuti pilihan "Rp per bulan": Pembelian saja / Penjualan saja / keduanya
        $tBeli = true;
        $tJual = false;
        $tPersen = false;

        $kepala = ['No', 'Kategori', 'Jenis', 'Label', 'Nama Produk', 'Harga Beli'];
        foreach ($kol as $m) {
            $kepala[] = $namaBln[$m] . ' (qty)';
        }
        $kepala[] = 'Total Qty';
        if ($tBeli) {
            $kepala[] = 'Total Rupiah';
        }
        if ($tJual) {
            $kepala[] = 'Nilai Penjualan (Total x Harga Jual)';
        }
        if ($tPersen) {
            $kepala[] = 'Presentasi HRG Beli & Jual';
        }
        array_push($kepala, 'Rata-rata (qty)', 'Rata-rata (Rp)');

        $r0 = 4;
        foreach ($kepala as $i => $t) {
            $ws->setCellValue([$i + 1, $r0], $t);
        }
        $nUtama = count($kepala);
        // posisi kolom ringkasan
        $cTotal = 7 + count($kol);
        $cur = $cTotal;
        $cBeli = $tBeli ? ++$cur : null;
        $cJual = $tJual ? ++$cur : null;
        $cPersen = $tPersen ? ++$cur : null;
        $cRata = ++$cur;
        $cRp = ++$cur;
        // Blok Rp per bulan (di kanan, setelah kolom utama)
        $tipeRp = match ($d['nilaiBulan']) { 'beli' => ['beli'], 'jual' => ['jual'], 'keduanya' => ['beli', 'jual'], default => [] };
        if ($d['nilaiBulan'] === 'keduanya') {
            $tipeRp[] = 'persen'; // blok persentase jual vs beli per bulan
        }
        foreach ($tipeRp as $t) {
            foreach ($kol as $m) {
                $kepala[] = $namaBln[$m] . ($t === 'persen' ? ' (Presentasi HRG Beli & Jual)' : ' (Rp ' . ($t === 'beli' ? 'Pembelian' : 'Penjualan') . ')');
            }
        }
        foreach ($kepala as $i => $t) {
            if ($i >= $nUtama) {
                $ws->setCellValue([$i + 1, $r0], $t);
            }
        }
        $nKol = count($kepala);
        $huruf = fn (int $n) => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($n);
        $ws->getStyle('A' . $r0 . ':' . $huruf($nKol) . $r0)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '162749']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
        ]);

        $r = $r0;
        foreach ($d['baris'] as $i => $b) {
            $r++;
            $v = [$i + 1, $b['kategori'], $b['jenis'], $b['label'], $b['nama'], $b['beli']];
            foreach ($kol as $m) {
                $v[] = $b['bulan'][$m] ?? 0;
            }
            $v[] = $b['total'];
            if ($tBeli) {
                $v[] = $b['nilai_beli'];
            }
            if ($tJual) {
                $v[] = $b['nilai_jual'];
            }
            if ($tPersen) {
                $v[] = $b['margin'] !== null ? round($b['margin'], 2) / 100 : null;
            }
            array_push($v, round($b['rata'], 1), $b['rp_rata'] !== null ? round($b['rp_rata']) : null);
            foreach ($tipeRp as $t) {
                foreach ($kol as $m) {
                    $v[] = $t === 'persen'
                        ? (($b['pct_bln'][$m] ?? null) !== null ? round($b['pct_bln'][$m], 2) / 100 : null)
                        : ($b['rp_' . $t][$m] ?? null);
                }
            }
            foreach ($v as $c => $nilai) {
                $ws->setCellValue([$c + 1, $r], $nilai);
            }
        }
        // baris total
        $r++;
        $ws->setCellValue([6, $r], 'Total');
        foreach ($kol as $c => $m) {
            $ws->setCellValue([7 + $c, $r], $d['totalBulan'][$m]);
        }
        $ws->setCellValue([$cTotal, $r], array_sum($d['totalBulan']));
        if ($tBeli) {
            $ws->setCellValue([$cBeli, $r], $d['totalNilaiBeli']);
        }
        if ($tJual) {
            $ws->setCellValue([$cJual, $r], $d['totalNilaiJual']);
        }
        if ($tPersen) {
            $ws->setCellValue([$cPersen, $r], $d['totalMargin'] !== null ? round($d['totalMargin'], 2) / 100 : null);
        }
        $ws->setCellValue([$cRata, $r], round($d['jumlahRata'], 1));
        $ws->setCellValue([$cRp, $r], round($d['totalRpRata']));
        $kk = $nUtama;
        foreach ($tipeRp as $t) {
            foreach ($kol as $m) {
                $kk++;
                $ws->setCellValue([$kk, $r], $t === 'persen'
                    ? (($d['totalPctBln'][$m] ?? null) !== null ? round($d['totalPctBln'][$m], 2) / 100 : null)
                    : $d['totalRp' . ucfirst($t)][$m]);
            }
        }
        $ws->getStyle('A' . $r . ':' . $huruf($nKol) . $r)->getFont()->setBold(true);
        $ws->getStyle('A' . $r . ':' . $huruf($nKol) . $r)->getFill()->setFillType('solid')->getStartColor()->setRGB('E5E7EB');

        $awalAngka = 6; // mulai kolom Harga Beli; kolom harga ikut format ribuan
        $ws->getStyle($huruf($awalAngka) . ($r0 + 1) . ':' . $huruf($nKol) . $r)->getNumberFormat()->setFormatCode('#,##0');
        if ($tipeRp) {
            $awalPersen = $nUtama + (count($tipeRp) - 1) * count($kol) + 1;
            $ws->getStyle($huruf($awalPersen) . ($r0 + 1) . ':' . $huruf($nKol) . $r)->getNumberFormat()->setFormatCode('0.00%');
        }
        $ws->getStyle($huruf($cRata) . ($r0 + 1) . ':' . $huruf($cRata) . $r)->getNumberFormat()->setFormatCode('#,##0.0');
        $ws->getStyle($huruf($cRp) . ($r0 + 1) . ':' . $huruf($cRp) . $r)->getNumberFormat()->setFormatCode('#,##0');
        if ($tPersen) {
            $ws->getStyle($huruf($cPersen) . ($r0 + 1) . ':' . $huruf($cPersen) . $r)->getNumberFormat()->setFormatCode('0.00%');
        }
        $ws->getStyle('A' . $r0 . ':' . $huruf($nKol) . $r)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('C8C8C8');
        foreach ([1 => 6, 2 => 22, 3 => 26, 4 => 12, 5 => 44, 6 => 13] as $c => $w) {
            $ws->getColumnDimensionByColumn($c)->setWidth($w);
        }
        for ($c = 7; $c <= $nKol; $c++) {
            $ws->getColumnDimensionByColumn($c)->setWidth($c > $nUtama ? 16 : ($c >= $cTotal ? 17 : 11));
        }
        $ws->freezePane('F' . ($r0 + 1));

        return response()->streamDownload(function () use ($buku) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($buku))->save('php://output');
        }, 'Rekap-Saldo-Penerimaan.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Hitung data rekap (dipakai halaman, PDF, dan Excel). */
    private function olahRekap(Request $request): array
    {

        $tahunList = $this->daftarTahun();
        $tahun = (int) $request->get('tahun', $tahunList[0] ?? date('Y'));
        $sumber = in_array($request->get('sumber'), ['mba', 'majalah'], true) ? $request->get('sumber') : null;

        $supplier = trim((string) $request->get('supplier')) ?: null;
        $kategori = trim((string) $request->get('kategori')) ?: null;
        $jenis    = trim((string) $request->get('jenis')) ?: null;
        // Pilihan cepat kelompok produk: modul / seragam (dicocokkan dari kata di Kategori atau Jenis Master Product)
        $kelompok = in_array($request->get('kelompok'), ['modul', 'seragam'], true) ? $request->get('kelompok') : null;
        $labelCari = strtolower(trim((string) $request->get('label')));

        // Rentang bulan: dari - sampai (kosong = Januari / Desember); kalau terbalik ditukar
        $dari   = max(1, min(12, (int) $request->get('dari') ?: 1));
        $sampai = max(1, min(12, (int) $request->get('sampai') ?: 12));
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $produk = Product::orderBy('id')->get(['kode', 'kategori', 'jenis', 'label', 'name', 'harga_beli', 'harga_jual', 'isi']);

        $namaBulanId = ['januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12];
        // Edisi majalah dari nama produk Master: "Majalah Edisi 161 ( September 2026 )" => [161, 9, 2026]
        $edisiDari = function (?string $nama) use ($namaBulanId): ?array {
            if (! $nama || ! preg_match('/edisi\s+(\d+)/i', $nama, $m)) {
                return null;
            }
            $bln = $thn = null;
            if (preg_match('/\(\s*([A-Za-z]+)\s+(\d{4})\s*\)/', $nama, $x) && isset($namaBulanId[strtolower($x[1])])) {
                $bln = $namaBulanId[strtolower($x[1])];
                $thn = (int) $x[2];
            }

            return [(int) $m[1], $bln, $thn];
        };
        $edisiLabel = [];   // label => [no, bulan, tahun]
        $edisiList = [];
        foreach ($produk as $p) {
            if ($e = $edisiDari($p->name)) {
                $edisiLabel[strtoupper(trim((string) $p->label))] = $e;
                $edisiList[$e[0]] = $p->name;
            }
        }
        ksort($edisiList);

        // Majalah: bulan dihitung menurut tanggal terima (bawaan) atau bulan edisi; Penerimaan MBA selalu menurut tanggal terima
        $bulanMajalah = $request->get('bulan_majalah') === 'edisi' ? 'edisi' : 'terima';

        $perLabel = [];
        // Label dicocokkan tanpa membedakan huruf besar/kecil (di Excel "EVS1", di Master "EvS1")
        $tambah = function (string $label, int $bln, int $jml) use (&$perLabel) {
            $label = strtoupper(trim($label));
            $perLabel[$label][$bln] = ($perLabel[$label][$bln] ?? 0) + $jml;
        };

        $dasar = PenerimaanBarang::query()->where('batal', false)->when($supplier, fn ($q) => $q->where('supplier', $supplier));

        if ($sumber !== 'majalah') {
            (clone $dasar)->where('sumber', 'mba')
                ->whereYear('tanggal', $tahun)->whereMonth('tanggal', '>=', $dari)->whereMonth('tanggal', '<=', $sampai)
                ->selectRaw('label, MONTH(tanggal) as bln, SUM(jumlah) as total')->groupBy('label', DB::raw('MONTH(tanggal)'))->get()
                ->each(fn ($a) => $tambah($a->label, (int) $a->bln, (int) $a->total));
        }
        if ($sumber !== 'mba') {
            foreach ((clone $dasar)->where('sumber', 'majalah')->get(['label', 'tanggal', 'jumlah']) as $r) {
                $e = $edisiLabel[strtoupper(trim((string) $r->label))] ?? null;
                if ($bulanMajalah === 'edisi' && $e && $e[1] && $e[2]) {
                    [$thn, $bln] = [$e[2], $e[1]];
                } else {
                    [$thn, $bln] = [(int) $r->tanggal->format('Y'), (int) $r->tanggal->format('n')];
                }
                if ($thn === $tahun && $bln >= $dari && $bln <= $sampai) {
                    $tambah($r->label, $bln, (int) $r->jumlah);
                }
            }
        }

        // Filter edisi majalah (khusus produk majalah): dari edisi - sampai edisi
        $edisiDariNo = (int) $request->get('edisi_dari') ?: null;
        $edisiSampaiNo = (int) $request->get('edisi_sampai') ?: null;
        if ($edisiDariNo && $edisiSampaiNo && $edisiDariNo > $edisiSampaiNo) {
            [$edisiDariNo, $edisiSampaiNo] = [$edisiSampaiNo, $edisiDariNo];
        }
        $pakaiEdisi = $edisiDariNo || $edisiSampaiNo;

        // Semua produk Master ditampilkan (urutan Master), sama seperti SALDO AKHIR di Excel; angka diambil dari penerimaan per Label.
        // "Sembunyikan yang kosong" = hanya produk yang ada penerimaannya pada rentang ini.
        $sembunyiKosong = $request->boolean('kosong');
        $cari = strtolower(trim((string) $request->get('cari')));

        $baris = [];
        foreach ($produk as $p) {
            if ($kategori && $p->kategori !== $kategori) {
                continue;
            }
            if ($jenis && $p->jenis !== $jenis) {
                continue;
            }
            // Rekap hanya memuat produk REGULER dari kelompok Modul dan Seragam biMBA.
            // English, TK, DLC / EBT / JKT, dan unit non-reguler tidak dimuat.
            $kj = strtolower(($p->kategori ?? '') . ' ' . ($p->jenis ?? ''));
            $jns = strtolower((string) $p->jenis);
            // Produk khusus yang tidak ikut rekap: Recycle dan biMBA SS
            $bukanReguler = preg_match('/english|\btk\b|\bdlc\b|\bebt\b|\bjkt\b|recycle|\bss\b/', $kj . ' ' . strtolower((string) $p->name . ' ' . (string) $p->label))
                || (str_contains($jns, 'unit') && ! preg_match('/reg[ua]ler/', $jns));
            $isModul = str_contains($kj, 'modul');
            $isSeragam = str_contains($kj, 'seragam');
            $masukKelompok = $kelompok === 'modul' ? $isModul : ($kelompok === 'seragam' ? $isSeragam : ($isModul || $isSeragam));
            if (! $masukKelompok || $bukanReguler) {
                continue;
            }
            if ($pakaiEdisi) {
                $no = ($edisiDari($p->name)[0] ?? null);
                if ($no === null || ($edisiDariNo && $no < $edisiDariNo) || ($edisiSampaiNo && $no > $edisiSampaiNo)) {
                    continue;
                }
            }
            $bulan = ($p->label !== null && $p->label !== '') ? ($perLabel[strtoupper(trim((string) $p->label))] ?? []) : [];
            if ($sembunyiKosong && ! $bulan) {
                continue;
            }
            $baris[] = ['kode' => $p->kode ?: '-', 'kategori' => $p->kategori, 'jenis' => $p->jenis, 'label' => (string) $p->label, 'nama' => $p->name, 'beli' => $p->harga_beli !== null ? (float) $p->harga_beli : null, 'jual' => $p->harga_jual !== null ? round((float) $p->harga_jual / max(1, (int) $p->isi)) : null, 'bulan' => $bulan];
        }
        // (Label yang tidak ada di Master Product tidak ditampilkan: rekap hanya memuat Modul & Seragam biMBA reguler.)
        if (false) {
            $labelMaster = $produk->pluck('label')->filter()->map(fn ($l) => strtoupper(trim((string) $l)))->flip();
            foreach ($perLabel as $label => $bulan) {
                if (! isset($labelMaster[$label])) {
                    $baris[] = ['kode' => '-', 'kategori' => '-', 'jenis' => '-', 'label' => (string) $label, 'nama' => '(label tidak ada di Master Product)', 'beli' => null, 'jual' => null, 'bulan' => $bulan];
                }
            }
        }
        if ($labelCari !== '') {
            $baris = array_filter($baris, fn ($b) => str_contains(strtolower($b['label']), $labelCari));
        }
        if ($cari !== '') {
            $baris = array_filter($baris, fn ($b) => str_contains(strtolower($b['label'] . ' ' . $b['nama'] . ' ' . $b['jenis'] . ' ' . $b['kategori']), $cari));
        }
        $baris = array_values($baris);

        // Rata-rata per bulan = total / jumlah bulan dalam rentang (bulan kosong ikut dihitung 0).
        // Total bawah menghitung tiap Label sekali (bila beberapa produk Master memakai Label yang sama, angkanya sama di tiap baris seperti di Excel).
        $jumlahBulan = $sampai - $dari + 1;
        $totalBulan = array_fill(1, 12, 0);
        $jumlahRata = 0.0;
        $totalRpRata = 0.0;
        $totalNilaiBeli = 0.0;
        $totalNilaiJual = 0.0;
        $totalRpBeli = array_fill(1, 12, 0.0);
        $totalRpJual = array_fill(1, 12, 0.0);
        $nilaiBulan = in_array($request->get('nilai_bulan'), ['beli', 'tanpa'], true) ? $request->get('nilai_bulan') : 'beli';
        $sudahHitung = [];
        $labelKembar = 0;
        foreach ($baris as &$b) {
            $b['total'] = array_sum($b['bulan']);
            $b['rata']  = $b['total'] / $jumlahBulan;
            $b['rp_rata'] = $b['beli'] !== null ? $b['rata'] * $b['beli'] : null; // Rp rata-rata per bulan = rata-rata qty x Harga Beli
            // Nilai penerimaan = total diterima x harga Master (beli = pembelian, jual = per satuan)
            $b['nilai_beli'] = $b['beli'] !== null ? $b['total'] * $b['beli'] : null;
            $b['nilai_jual'] = $b['jual'] !== null ? $b['total'] * $b['jual'] : null;
            // Nilai Rp per bulan = jumlah bulan itu x harga Master
            $b['rp_beli'] = [];
            $b['rp_jual'] = [];
            $b['pct_bln'] = [];
            foreach ($b['bulan'] as $m => $v) {
                $b['rp_beli'][$m] = $b['beli'] !== null ? $v * $b['beli'] : null;
                $b['rp_jual'][$m] = $b['jual'] !== null ? $v * $b['jual'] : null;
                // Persentase harga jual vs beli untuk bulan itu: (penjualan - pembelian) / pembelian
                $b['pct_bln'][$m] = ($b['rp_beli'][$m] && $b['rp_jual'][$m] !== null) ? ($b['rp_jual'][$m] - $b['rp_beli'][$m]) / $b['rp_beli'][$m] * 100 : null;
            }
            // Margin % = (penjualan - pembelian) / pembelian
            $b['margin'] = ($b['nilai_beli'] && $b['nilai_jual'] !== null) ? ($b['nilai_jual'] - $b['nilai_beli']) / $b['nilai_beli'] * 100 : null;
            if ($b['label'] === '' || ! isset($sudahHitung[$b['label']])) {
                $sudahHitung[$b['label']] = true;
                $jumlahRata += $b['rata'];
                $totalRpRata += $b['rp_rata'] ?? 0;
                $totalNilaiBeli += $b['nilai_beli'] ?? 0;
                $totalNilaiJual += $b['nilai_jual'] ?? 0;
                foreach ($b['bulan'] as $m => $v) {
                    $totalBulan[$m] += $v;
                    $totalRpBeli[$m] += $b['rp_beli'][$m] ?? 0;
                    $totalRpJual[$m] += $b['rp_jual'][$m] ?? 0;
                }
            } elseif ($b['total'] > 0) {
                $labelKembar++;
            }
        }
        unset($b);
        $totalPctBln = [];
        for ($m = 1; $m <= 12; $m++) {
            $totalPctBln[$m] = $totalRpBeli[$m] > 0 ? ($totalRpJual[$m] - $totalRpBeli[$m]) / $totalRpBeli[$m] * 100 : null;
        }

        $supplierList = PenerimaanBarang::query()->whereNotNull('supplier')->where('supplier', '!=', '')->distinct()->orderBy('supplier')->pluck('supplier');
        $kategoriList = Product::whereNotNull('kategori')->where('kategori', '!=', '')->distinct()->orderBy('kategori')->pluck('kategori');
        $jenisList = Product::whereNotNull('jenis')->where('jenis', '!=', '')->when($kategori, fn ($q) => $q->where('kategori', $kategori))->distinct()->orderBy('jenis')->pluck('jenis');

        return [
            'baris'      => $baris,
            'labelKembar' => $labelKembar,
            'edisiList'  => $edisiList,
            'fEdisiDari' => $edisiDariNo,
            'fEdisiSampai' => $edisiSampaiNo,
            'bulanMajalah' => $bulanMajalah,
            'totalBulan' => $totalBulan,
            'tahun'      => $tahun,
            'tahunList'  => $tahunList,
            'sumber'     => $sumber,
            'dari'       => $dari,
            'sampai'     => $sampai,
            'jumlahBulan' => $jumlahBulan,
            'jumlahRata' => $jumlahRata,
            'totalRpRata' => $totalRpRata,
            'totalNilaiBeli' => $totalNilaiBeli,
            'totalNilaiJual' => $totalNilaiJual,
            'nilaiBulan' => $nilaiBulan,
            'tBeli' => true,   // rekap ini khusus pembelian: semua nilai Rp dari Harga Beli
            'tJual' => false,
            'tPersen' => false,
            'totalRpBeli' => $totalRpBeli,
            'totalRpJual' => $totalRpJual,
            'totalPctBln' => $totalPctBln,
            'totalMargin' => $totalNilaiBeli > 0 ? ($totalNilaiJual - $totalNilaiBeli) / $totalNilaiBeli * 100 : null,
            'supplierList' => $supplierList,
            'kategoriList' => $kategoriList,
            'jenisList'  => $jenisList,
            'fSupplier'  => $supplier,
            'fKategori'  => $kategori,
            'fJenis'     => $jenis,
            'fKelompok'  => $kelompok,
        ];
    }
}
