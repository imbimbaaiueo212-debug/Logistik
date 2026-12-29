<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap Saldo Penerimaan</title>
<style>
    @page { margin: 20px 24px 32px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #111; }
    .merek { font-size: 11pt; font-weight: bold; color: #E85D2A; margin: 0 0 4px; }
    h1 { font-size: 13pt; margin: 0 0 3px; }
    .sub { color: #555; font-size: 8.5pt; margin-bottom: 8px; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th { background: #162749; color: #fff; padding: 4px 3px; text-align: center; vertical-align: middle; font-size: 9pt; border: 1px solid #44557a; }
    tr.spacer th { padding: 0; border: 0; height: 0; line-height: 0; font-size: 0; background: transparent; }
    td { padding: 4px 3px; font-size: 9pt; border: 1px solid #c8c8c8; text-align: right; white-space: nowrap; }
    .rp { display: block; font-size: 8pt; color: #1e3a8a; }   /* Rupiah = biru tua */
    .q { color: #111; font-weight: bold; font-size: 10pt; }                      /* Qty = hitam */
    td.l { text-align: left; white-space: normal; }
    td.c { text-align: center; }
    td.hrg { font-size: 7.5pt; color: #1e3a8a; padding-left: 1px; padding-right: 2px; white-space: nowrap; }   /* Harga Beli = biru tua, awalan Rp */
    td.lbl { white-space: nowrap; font-size: 8pt; }   /* label panjang (mis. KAXXXXL01) turun baris, tidak keluar tabel */
    td.kosong { color: #bbb; }
    tr.total td { background: #e5e7eb; font-weight: bold; font-size: 9pt; padding-left: 1px; padding-right: 1px; }
    .ringkas { background: #f3f4f6; }
    .ket { border: 1px solid #d1d5db; background: #f9fafb; padding: 5px 8px; margin-bottom: 8px; font-size: 8pt; color: #374151; line-height: 1.55; }
    .ket b.j { color: #111; }
    .ket .biru { color: #1e3a8a; }
    .ket .oren { color: #c2410c; }
    table.rk { width: 100%; border-collapse: separate; border-spacing: 0; table-layout: fixed; margin-bottom: 10px; }
    table.rk > tbody > tr > td { border: 0; padding: 0 4px 0 0; vertical-align: top; text-align: left; font-size: 8pt; white-space: normal; }
    table.rk > tbody > tr > td + td { padding: 0 0 0 4px; }
    table.rkd { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.rkd th { padding: 3px 3px; font-size: 8pt; color: #fff; border: 1px solid #44557a; }
    table.rkd th.hij { background: #166534; border-color: #166534; }
    table.rkd th.mer { background: #9a3412; border-color: #9a3412; }
    table.rkd td { padding: 3px 4px; font-size: 8.5pt; border: 1px solid #d1d5db; white-space: nowrap; }
    table.rkd tr.spacer th { padding: 0; border: 0; height: 0; line-height: 0; font-size: 0; background: transparent; }
    table.rkd td.n { text-align: right; }
    table.rkd td.t { text-align: left; }
    table.rkd td.lb { font-size: 7pt; white-space: nowrap; }
    table.rkd td.nm { font-size: 7.5pt; white-space: normal; line-height: 1.25; }
    table.rkd td.rpb { text-align: right; color: #1e3a8a; }
</style>
</head>
<body>
@php
    $namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $kolBulan = range($dari, $sampai);
    $n = count($kolBulan);
    $penuh = ($dari === 1 && $sampai === 12);
    $namaRentang = $dari === $sampai ? $namaBulan[$dari] : $namaBulan[$dari] . ' - ' . $namaBulan[$sampai];
    $labelTotal = ($penuh ? '' : $namaRentang . ' ') . $tahun;
    $fmt = fn ($v) => $v ? number_format($v, 0, ',', '.') : '-';
    // jumlah diterima (qty) = angka hijau; Rupiah = angka biru kecil di bawahnya
    $fmtQ = fn ($v) => ! $v ? '-' : '<span class="q">' . number_format($v, 0, ',', '.') . '</span>';
    $fmtRata = fn ($v) => $v ? rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') : '-';
    $fmtPct = fn ($v) => $v ? number_format($v, 2, ',', '.') . '%' : '-';

    // ===== Lebar kolom menyesuaikan ISI (A4 landscape: lebar tabel ~794 pt) =====
    // Kolom Label, Nama Produk, Harga Beli, Total Qty & Rp, dan Rata-rata dibuat sesempit isinya;
    // seluruh sisa lebar dibagi rata ke kolom bulan, lalu ukuran font disesuaikan agar angka tidak keluar dari kolomnya.
    $LEBAR = 794.0;
    $em = function (string $t): float {   // perkiraan lebar teks dalam "em" (font DejaVu Sans)
        $d = preg_match_all('/\d/', $t);
        $p = substr_count($t, '.') + substr_count($t, ',');

        return $d * 0.636 + $p * 0.318 + max(0, mb_strlen($t) - $d - $p) * 0.62;
    };
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $emQM = $emRM = $emQT = $emRT = $emQR = $emRR = 3.0;   // terpanjang: qty bulan, Rp bulan, qty total, Rp total, qty rata, Rp rata
    $maxLabel = 3; $maxHrg = 8; $kataTerpanjang = 6;
    foreach ($baris as $bb) {
        $maxLabel = max($maxLabel, mb_strlen((string) ($bb['label'] ?? '')));
        if (($bb['beli'] ?? null) !== null) { $maxHrg = max($maxHrg, mb_strlen('Rp ' . $ang($bb['beli']))); }
        foreach (preg_split('/\s+/', (string) ($bb['nama'] ?? '')) as $kt) { $kataTerpanjang = max($kataTerpanjang, mb_strlen($kt)); }
        foreach ($kolBulan as $mm) {
            $emQM = max($emQM, $em($ang($bb['bulan'][$mm] ?? 0)));
            if (($bb['rp_beli'][$mm] ?? null) !== null) { $emRM = max($emRM, $em($ang($bb['rp_beli'][$mm]))); }
        }
        $emQT = max($emQT, $em($ang($bb['total'] ?? 0)));
        if (($bb['nilai_beli'] ?? null) !== null) { $emRT = max($emRT, $em($ang($bb['nilai_beli']))); }
        $emQR = max($emQR, $em($fmtRata($bb['rata'] ?? 0)));
        if (($bb['rp_rata'] ?? null) !== null) { $emRR = max($emRR, $em($ang($bb['rp_rata']))); }
    }
    // baris Total (bawah) ikut menentukan lebar kolom Total & Rata-rata
    $emQT = max($emQT, $em($ang(array_sum($totalBulan))));
    $emRT = max($emRT, $em($ang($totalNilaiBeli)));
    $emQR = max($emQR, $em($fmtRata($jumlahRata)));
    $emRR = max($emRR, $em($ang($totalRpRata)));
    $emQMT = 3.0; $emRMT = 3.0;   // baris Total per bulan
    foreach ($kolBulan as $mm) {
        $emQMT = max($emQMT, $em($ang($totalBulan[$mm] ?? 0)));
        $emRMT = max($emRMT, $em($ang($totalRpBeli[$mm] ?? 0)));
    }

    $pakaiNilai = $n <= 8;
    $nNilai = $pakaiNilai ? ($tJual ? 1 : 0) : 0;   // jumlah kolom Nilai yang tampil
    $nPersen = ($pakaiNilai && $tPersen) ? 1 : 0;
    $wNilai = 7.5; $wMargin = 5.5;
    $pakaiRpBulan = $nilaiBulan !== 'tanpa'; // Rp per bulan ikut tampil di bawah qty (sama seperti rekap di layar)
    $pakaiHarga = true;   // Harga Beli selalu tampil di PDF (sama seperti rekap di layar dan Excel)
    $pakaiJenis = false;

    $wNo   = 3.2;
    $wLabel = max(4.5, ($maxLabel * 0.68 * 8 + 8) / $LEBAR * 100);
    $wHrg  = max(6, ($maxHrg * 0.636 * 7.5 + 6) / $LEBAR * 100);
    $wNama = max(8, min(18, ($kataTerpanjang * 0.62 * 9 + 8) / $LEBAR * 100));
    $tetap = $wNo + $wLabel + $wHrg + $wNama + $nNilai * $wNilai + $nPersen * $wMargin;

    $fq0 = $n <= 4 ? 10 : ($n <= 6 ? 9.5 : ($n <= 8 ? 9 : 8.5));   // font qty (tebal)
    $fr0 = $n <= 4 ? 8 : ($n <= 6 ? 7.5 : ($n <= 8 ? 7 : 6.5));    // font Rupiah (biru)
    $fq = $fq0; $fr = $fr0; $wTotal = 8; $wRata = 6.5; $wBulan = 5;
    for ($sk = 1.0; $sk >= 0.55; $sk -= 0.05) {
        $fq = round($fq0 * $sk, 1);
        $fr = round($fr0 * $sk, 1);
        $wTotal = max(8, (max($emQT * $fq * 1.12, $emRT * $fr) + 8) / $LEBAR * 100);
        $wRata  = max(6.5, (max($emQR * $fq * 1.12, $emRR * $fr) + 8) / $LEBAR * 100);
        $wBulan = (100 - $tetap - $wTotal - $wRata) / $n;
        $perlu  = (max($emQM * $fq * 1.12, $emRM * $fr) + 6) / $LEBAR * 100;
        if ($wBulan >= $perlu) { break; }
    }
    if ($wBulan > 12) {   // rentang pendek: kolom bulan tidak perlu terlalu lebar, sisanya untuk Nama Produk
        $wNama += ($wBulan - 12) * $n;
        $wBulan = 12;
    }
    // Baris Total per bulan: font dihitung agar angka terpanjang pas di kolom bulan
    $tersedia = $wBulan / 100 * $LEBAR - 5;
    $qTot = max(5, min($fq, floor($tersedia / ($emQMT * 1.12) * 10) / 10));
    $rpTot = max(4, min($fr, floor($tersedia / $emRMT * 0.95 * 10) / 10));
    $rpBaris = $fr;
    $wJenis = 0;
    $fmtRpTot = fn ($v) => number_format($v, 0, ',', '.');

    $filter = [];
    if ($sumber) { $filter[] = $sumber === 'mba' ? 'Penerimaan MBA' : 'Penerimaan Majalah'; }
    if ($fSupplier) { $filter[] = 'Supplier: ' . $fSupplier; }
    $filter[] = 'Reguler: ' . (empty($fKelompok) ? 'Modul, Seragam Anak & Majalah' : ($fKelompok === 'modul' ? 'Modul' : ($fKelompok === 'majalah' ? 'Majalah' : 'Seragam Anak')));
    if ($fKategori) { $filter[] = 'Kategori: ' . $fKategori; }
    if ($fJenis) { $filter[] = 'Jenis: ' . $fJenis; }
    if (request('label')) { $filter[] = 'Label: ' . request('label'); }
    if ($fEdisiDari || $fEdisiSampai) { $filter[] = 'Edisi majalah: ' . ($fEdisiDari ?: '...') . ' - ' . ($fEdisiSampai ?: '...'); }
    // keterangan "bulan majalah" hanya relevan bila Majalah ikut tampil dan pilihannya diisi (bukan "semua")
    if (in_array($fKelompok ?? '', ['', 'majalah'], true) && in_array(request('bulan_majalah'), ['terima', 'edisi'], true)) {
        $filter[] = 'Bulan majalah menurut ' . ($bulanMajalah === 'edisi' ? 'bulan edisi' : 'tanggal terima');
    }
@endphp
@if($n > 6)
<style>
    /* rentang lebar: kolom bulan lebih sempit */
    th { font-size: 8.5pt; }
    td { font-size: 8.5pt; padding-left: 1.5px; padding-right: 1.5px; }
    tr.total td { font-size: 8.5pt; }
    td.l { padding-left: 3px; padding-right: 3px; }
</style>
@endif
<style>
    /* ukuran font qty dan Rupiah dihitung dari lebar kolom (lihat perhitungan di atas) */
    .q  { font-size: {{ $fq }}pt; }
    .rp { font-size: {{ $rpBaris }}pt; }
    tr.total td { padding-left: 0; padding-right: 2px; }
    tr.total .rp { font-size: {{ $rpTot }}pt; font-weight: bold; }
    tr.total .q { font-size: {{ $qTot }}pt; }
    tr.total td { white-space: nowrap; }
    tr.total .rp { white-space: normal; line-height: 1.15; }
</style>
<div class="merek">biMBA-AIUEO Logistik</div>
<h1>Rekap Saldo Penerimaan &mdash; {{ $labelTotal }}</h1>
<div class="sub">
    {{ implode(' · ', $filter) }} &middot; {{ count($baris) }} produk
    @if(!empty($pdfTanpaKosong)) <br>Produk tanpa penerimaan pada rentang ini tidak dimuat di PDF.@endif
    @if(! $pakaiRpBulan && $nilaiBulan !== 'tanpa') <br>Rp per bulan tidak dimuat di PDF karena rentang bulan lebar; lihat di Excel.@endif
</div>
<div class="ket">
    <b>Cara membaca angka:</b><br>
    <b class="j">Angka hitam tebal</b> = jumlah diterima (qty).<br>
    <span class="biru"><b>Rp</b> (biru tua, kecil di bawah qty)</span> = qty &times; Harga Beli (pembelian).<br>
    Semua nilai Rp di tabel ini diambil dari <b>Harga Beli</b> Master Product.<br>
    Kolom <b>Total</b> = total qty, dengan Rp di bawahnya = Total Qty &times; Harga Beli. Baris <b>Total</b> di bawah dihitung dari semua produk yang tampil.<br>
    <b>Rata-rata</b> = total &divide; {{ $jumlahBulan }} bulan (bulan kosong dihitung 0), dengan Rp di bawahnya (rata-rata &times; Harga Beli).<br>
</div>


@php
    // Ringkasan: peringkat berdasarkan jumlah diterima (qty) yang ada penerimaannya
    $adaTerima = array_values(array_filter($baris, fn ($x) => (int) ($x['total'] ?? 0) > 0));
    usort($adaTerima, fn ($x, $y) => [(int) $y['total'], (string) $x['label']] <=> [(int) $x['total'], (string) $y['label']]);
    $banyakN = min(5, count($adaTerima));
    $terbanyak = array_slice($adaTerima, 0, $banyakN);
    $tersedikit = array_slice(array_reverse($adaTerima), 0, $banyakN);
    $tanpaTerima = count($baris) - count($adaTerima);
@endphp
@if(count($adaTerima))
<table class="rk">
<tbody>
<tr>
<td>
    <table class="rkd">
        <thead><tr class="spacer"><th style="width:5%"></th><th style="width:12%"></th><th style="width:46%"></th><th style="width:17%"></th><th style="width:20%"></th></tr>
        <tr><th class="hij" colspan="5">PRODUK PALING BANYAK DITERIMA</th></tr>
        <tr><th class="hij">#</th><th class="hij">Label</th><th class="hij">Nama</th><th class="hij">Qty</th><th class="hij">Rp</th></tr></thead>
        <tbody>
        @foreach($terbanyak as $i => $x)
            <tr><td style="text-align:center">{{ $i + 1 }}</td><td class="t lb">{{ $x['label'] }}</td><td class="t nm">{{ $x['nama'] }}</td><td class="n"><b>{{ $ang($x['total']) }}</b></td><td class="rpb">{{ ($x['nilai_beli'] ?? null) !== null ? $ang($x['nilai_beli']) : '-' }}</td></tr>
        @endforeach
        </tbody>
    </table>
</td>
<td>
    <table class="rkd">
        <thead><tr class="spacer"><th style="width:5%"></th><th style="width:12%"></th><th style="width:46%"></th><th style="width:17%"></th><th style="width:20%"></th></tr>
        <tr><th class="mer" colspan="5">PRODUK PALING SEDIKIT DITERIMA</th></tr>
        <tr><th class="mer">#</th><th class="mer">Label</th><th class="mer">Nama</th><th class="mer">Qty</th><th class="mer">Rp</th></tr></thead>
        <tbody>
        @foreach($tersedikit as $i => $x)
            <tr><td style="text-align:center">{{ $i + 1 }}</td><td class="t lb">{{ $x['label'] }}</td><td class="t nm">{{ $x['nama'] }}</td><td class="n"><b>{{ $ang($x['total']) }}</b></td><td class="rpb">{{ ($x['nilai_beli'] ?? null) !== null ? $ang($x['nilai_beli']) : '-' }}</td></tr>
        @endforeach
        </tbody>
    </table>
</td>
</tr>
</tbody>
</table>
<div style="font-size:7.5pt;color:#555;margin:-6px 0 8px">Peringkat menurut total qty diterima pada rentang ini (dari {{ count($adaTerima) }} produk yang ada penerimaan{{ $tanpaTerima > 0 ? '; ' . $tanpaTerima . ' produk tanpa penerimaan tidak diperingkat' : '' }}).</div>
@endif

<table>
<thead>
    <tr class="spacer">
        <th style="width: {{ $wNo }}%"></th>
        <th style="width: {{ $wLabel }}%"></th>
        <th style="width: {{ $wNama }}%"></th>
        @if($pakaiJenis)<th style="width: {{ $wJenis }}%"></th>@endif
        @if($pakaiHarga)<th style="width: {{ $wHrg }}%"></th>@endif
        @foreach($kolBulan as $m)<th style="width: {{ $wBulan }}%"></th>@endforeach
        <th style="width: {{ $wTotal }}%"></th>@if($pakaiNilai && $tJual)<th style="width: {{ $wNilai }}%"></th>@endif @if($nPersen)<th style="width: {{ $wMargin }}%"></th>@endif<th style="width: {{ $wRata }}%"></th>
    </tr>
    <tr>
        <th>No</th><th>Label</th><th>Nama Produk</th>
        @if($pakaiJenis)<th>Jenis</th>@endif
        @if($pakaiHarga)<th>Harga<br>Beli</th>@endif
        @foreach($kolBulan as $m)<th>{{ $n === 1 ? $namaBulan[$m] : $bln[$m - 1] }}</th>@endforeach
        <th>Total<br>Qty &amp; Rp</th>@if($pakaiNilai && $tJual)<th>Nilai<br>Penjualan</th>@endif @if($nPersen)<th>% Hrg Beli<br>&amp; Jual</th>@endif<th>Rata-<br>rata</th>
    </tr>
</thead>
<tbody>
@forelse($baris as $i => $b)
    <tr>
        <td class="c">{{ $i + 1 }}</td>
        <td class="l lbl">{{ $b['label'] }}</td>
        <td class="l">{{ $b['nama'] }}</td>
        @if($pakaiJenis)<td class="l">{{ $b['jenis'] }}</td>@endif
        @if($pakaiHarga)
            <td class="hrg">{{ $b['beli'] !== null ? 'Rp ' . number_format($b['beli'], 0, ',', '.') : '-' }}</td>
        @endif
        @foreach($kolBulan as $m)
            <td class="{{ ($b['bulan'][$m] ?? 0) ? '' : 'kosong' }}">{!! $fmtQ($b['bulan'][$m] ?? 0) !!}
                @if($pakaiRpBulan && ($b['bulan'][$m] ?? 0))
                    @if(in_array($nilaiBulan, ['beli', 'keduanya'], true) && ($b['rp_beli'][$m] ?? null) !== null)<span class="rp">{{ number_format($b['rp_beli'][$m], 0, ',', '.') }}</span>@endif
                    @if(in_array($nilaiBulan, ['jual', 'keduanya'], true) && ($b['rp_jual'][$m] ?? null) !== null)<span class="rp">Jual {{ number_format($b['rp_jual'][$m], 0, ',', '.') }}</span>@endif
                    @if($nilaiBulan === 'keduanya' && ($b['pct_bln'][$m] ?? null) !== null)<span class="rp"><b>{{ number_format($b['pct_bln'][$m], 1, ',', '.') }}%</b></span>@endif
                @endif
            </td>
        @endforeach
        <td class="ringkas">{!! $fmtQ($b['total']) !!}
            @if($b['total'] && $b['nilai_beli'] !== null)<span class="rp">{{ number_format($b['nilai_beli'], 0, ',', '.') }}</span>@endif
        </td>
        @if($pakaiNilai && $tJual)
            <td class="ringkas">{{ $b['nilai_jual'] !== null && $b['total'] ? number_format($b['nilai_jual'], 0, ',', '.') : '-' }}</td>
        @endif
        @if($nPersen)
            <td class="ringkas">{{ $b['margin'] !== null && $b['total'] ? number_format($b['margin'], 1, ',', '.') . '%' : '-' }}</td>
        @endif
        <td class="ringkas">{!! $b['rata'] ? '<span class="q">' . $fmtRata($b['rata']) . '</span>' : '-' !!}
            @if($pakaiRpBulan && $b['rata'] && $b['rp_rata'] !== null)<span class="rp">{{ number_format($b['rp_rata'], 0, ',', '.') }}</span>@endif
        </td>
    </tr>
@empty
    <tr><td colspan="{{ 5 + $n + ($pakaiJenis ? 1 : 0) + ($pakaiHarga ? 1 : 0) + $nNilai + $nPersen }}" class="c">Tidak ada data.</td></tr>
@endforelse
@if(count($baris))
    <tr class="total">
        <td colspan="{{ 3 + ($pakaiJenis ? 1 : 0) + ($pakaiHarga ? 1 : 0) }}" style="text-align:right">Total</td>
        @foreach($kolBulan as $m)<td>{!! $fmtQ($totalBulan[$m]) !!}
            @if($pakaiRpBulan && $totalBulan[$m])
                @if(in_array($nilaiBulan, ['beli', 'keduanya'], true))<span class="rp">{!! $fmtRpTot($totalRpBeli[$m]) !!}</span>@endif
                @if(in_array($nilaiBulan, ['jual', 'keduanya'], true))<span class="rp">Jual {!! $fmtRpTot($totalRpJual[$m]) !!}</span>@endif
                @if($nilaiBulan === 'keduanya' && ($totalPctBln[$m] ?? null) !== null)<span class="rp"><b>{{ number_format($totalPctBln[$m], 1, ',', '.') }}%</b></span>@endif
            @endif
        </td>@endforeach
        <td>{!! $fmtQ(array_sum($totalBulan)) !!}
            @if(array_sum($totalBulan))<span class="rp">{{ number_format($totalNilaiBeli, 0, ',', '.') }}</span>@endif
        </td>@if($pakaiNilai && $tJual)<td>{{ $fmt($totalNilaiJual) }}</td>@endif @if($nPersen)<td>{{ $totalMargin !== null ? number_format($totalMargin, 1, ',', '.') . '%' : '-' }}</td>@endif<td>{!! $jumlahRata ? '<span class="q">' . $fmtRata($jumlahRata) . '</span>' : '-' !!}
            @if($pakaiRpBulan && $jumlahRata)<span class="rp">{{ number_format($totalRpRata, 0, ',', '.') }}</span>@endif
        </td>
    </tr>
@endif
</tbody>
</table>

<script type="text/php">
    if (isset($pdf)) {
        $font  = $fontMetrics->get_font('DejaVu Sans', 'normal');
        $size  = 8;
        $warna = [0.35, 0.35, 0.35];
        $y     = $pdf->get_height() - 22;
        $lebarKanan = $fontMetrics->get_text_width('Halaman 99 dari 99', $font, $size);

        $pdf->line(24, $y - 6, $pdf->get_width() - 24, $y - 6, [0.75, 0.75, 0.75], 0.5);
        $pdf->page_text(24, $y, 'Dibuat {{ now()->format('d/m/Y H:i') }}', $font, $size, $warna);
        $pdf->page_text($pdf->get_width() - 24 - $lebarKanan, $y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, $size, $warna);
    }
</script>
</body>
</html>
