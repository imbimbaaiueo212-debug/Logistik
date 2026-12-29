<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap Penjualan</title>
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
    td.l { text-align: left; white-space: normal; }
    td.c { text-align: center; }
    td.lbl { white-space: nowrap; font-size: 8pt; text-align: left; }
    td.kosong { color: #bbb; }
    .rp { display: block; color: #1e3a8a; }
    .ringkas { background: #f3f4f6; }
    tr.total td { background: #e5e7eb; font-weight: bold; white-space: nowrap; }
    .ket { border: 1px solid #d1d5db; background: #f9fafb; padding: 5px 8px; margin-bottom: 8px; font-size: 8pt; color: #374151; line-height: 1.55; }
    .ket .biru { color: #1e3a8a; }
    .ket .oren { color: #c2410c; }
    table.rk { width: 100%; border-collapse: separate; border-spacing: 0; table-layout: fixed; margin-bottom: 10px; }
    table.rk > tbody > tr > td { border: 0; padding: 0 4px 0 0; vertical-align: top; text-align: left; white-space: normal; }
    table.rk > tbody > tr > td + td { padding: 0 0 0 4px; }
    table.rkd { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.rkd th { padding: 3px 3px; font-size: 8pt; color: #fff; border: 1px solid #44557a; }
    table.rkd th.hij { background: #166534; border-color: #166534; }
    table.rkd th.mer { background: #9a3412; border-color: #9a3412; }
    table.rkd tr.spacer th { padding: 0; border: 0; height: 0; line-height: 0; font-size: 0; background: transparent; }
    table.rkd td { padding: 3px 4px; font-size: 8.5pt; border: 1px solid #d1d5db; white-space: nowrap; }
    table.rkd td.n { text-align: right; }
    table.rkd td.t { text-align: left; }
    table.rkd td.lb { font-size: 7pt; }
    table.rkd td.nm { font-size: 7.5pt; white-space: normal; line-height: 1.25; }
    table.rkd td.rpb { text-align: right; color: #1e3a8a; }
    table.tot { width: 62%; }
    table.tot th { padding: 6px 6px; font-size: 10pt; }
    table.tot td { padding: 6px 10px; font-size: 11pt; border: 1px solid #c8c8c8; }
    table.tot td.b { text-align: left; font-weight: bold; font-size: 10.5pt; }
    table.tot td.q2 { text-align: right; font-weight: bold; color: #111; }
    table.tot td.r2 { text-align: right; color: #1e3a8a; }
    table.tot tr.gt td { background: #e5e7eb; font-weight: bold; }
    table.tot tr.gt2 td { background: #f3f4f6; }
</style>
</head>
<body>
@php
    $bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $n = count($kolBulan);
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $fmtRata = fn ($v) => $v ? rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') : '-';

    // ===== lebar kolom menyesuaikan isi (A4 landscape, lebar tabel ~794 pt) =====
    $LEBAR = 794.0;
    $em = function (string $t): float {
        $d = preg_match_all('/\d/', $t);
        $p = substr_count($t, '.') + substr_count($t, ',');

        return $d * 0.636 + $p * 0.318 + max(0, mb_strlen($t) - $d - $p) * 0.62;
    };
    $emQM = $emRM = $emQT = $emRT = $emQR = $emRR = 3.0;
    $maxLabel = 3; $kataTerpanjang = 6;
    foreach ($baris as $bb) {
        $maxLabel = max($maxLabel, mb_strlen((string) $bb['label']));
        foreach (preg_split('/\s+/', (string) $bb['nama']) as $kt) { $kataTerpanjang = max($kataTerpanjang, mb_strlen($kt)); }
        foreach ($kolBulan as $mm) {
            $emQM = max($emQM, $em($ang($bb['bulan'][$mm] ?? 0)));
            $emRM = max($emRM, $em($ang($bb['rp'][$mm] ?? 0)));
        }
        $emQT = max($emQT, $em($ang($bb['total'])));
        $emRT = max($emRT, $em($ang($bb['nilai'])));
        $emQR = max($emQR, $em($fmtRata($bb['rata'])));
        $emRR = max($emRR, $em($ang($bb['rp_rata'])));
    }
    $emQT = max($emQT, $em($ang(array_sum($totalBulan))));
    $emRT = max($emRT, $em($ang($totalNilai)));
    $emQR = max($emQR, $em($fmtRata($jumlahRata)));
    $emRR = max($emRR, $em($ang($totalRpRata)));
    $emQMT = 3.0;
    foreach ($kolBulan as $mm) { $emQMT = max($emQMT, $em($ang($totalBulan[$mm] ?? 0))); }

    $wNo = 3.2;
    $wLabel = max(5, ($maxLabel * 0.68 * 8 + 8) / $LEBAR * 100);
    $wNama = max(10, min(20, ($kataTerpanjang * 0.62 * 9 + 8) / $LEBAR * 100));
    $tetap = $wNo + $wLabel + $wNama;
    $fq0 = $n <= 4 ? 10 : ($n <= 6 ? 9.5 : ($n <= 8 ? 9 : 8.5));
    $fr0 = $n <= 4 ? 8 : ($n <= 6 ? 7.5 : ($n <= 8 ? 7 : 6.5));
    $fq = $fq0; $fr = $fr0; $wTotal = 8; $wRata = 6.5; $wBulan = 5;
    for ($sk = 1.0; $sk >= 0.55; $sk -= 0.05) {
        $fq = round($fq0 * $sk, 1);
        $fr = round($fr0 * $sk, 1);
        $wTotal = max(8, (max($emQT * $fq * 1.12, $emRT * $fr) + 8) / $LEBAR * 100);
        $wRata = max(6.5, (max($emQR * $fq * 1.12, $emRR * $fr) + 8) / $LEBAR * 100);
        $wBulan = (100 - $tetap - $wTotal - $wRata) / $n;
        $perlu = (max($emQM * $fq * 1.12, $emRM * $fr) + 6) / $LEBAR * 100;
        if ($wBulan >= $perlu) { break; }
    }
    if ($wBulan > 12) {
        $wNama += ($wBulan - 12) * $n;
        $wBulan = 12;
    }
    $tersedia = $wBulan / 100 * $LEBAR - 5;
    $qTot = max(5, min($fq, floor($tersedia / ($emQMT * 1.12) * 10) / 10));

    $filter = [$namaSumber, $status === 'dibayar' ? 'Hanya order yang sudah dibayar' : 'Semua order', 'Bulan menurut tanggal ' . ($tanggal === 'pesan' ? 'pesan' : 'bayar')];
    if ($fKategori !== '') { $filter[] = 'Kategori: ' . $fKategori; }
    if ($fJenis !== '') { $filter[] = 'Jenis: ' . $fJenis; }
    if ($fSub !== '') { $filter[] = 'Sub kategori: ' . $fSub; }
    if ($fLabel !== '') { $filter[] = 'SKU/Label: ' . $fLabel; }
    if ($cari !== '') { $filter[] = 'Cari: ' . $cari; }
@endphp
<style>
    .q  { font-size: {{ $fq }}pt; font-weight: bold; }
    .rp { font-size: {{ $fr }}pt; }
    tr.total .q { font-size: {{ $qTot }}pt; }
</style>
<div class="merek">biMBA-AIUEO Logistik</div>
<h1>Rekap Penjualan &mdash; {{ $labelTotal }}</h1>
<div class="sub">{{ implode(' · ', $filter) }} &middot; {{ count($baris) }} produk</div>

<div class="ket">
    <b>Cara membaca angka:</b><br>
    <b>Angka hitam tebal</b> = jumlah terjual (qty order &times; Isi di Master Produk).<br>
    <span class="biru"><b>Rp</b> (biru tua, kecil di bawah qty)</span> = nilai penjualan (qty &times; harga jual item order).<br>
    Kolom <b>Total</b> = total qty, dengan Rp di bawahnya. Baris <b>Total</b> di bawah dihitung dari semua produk yang tampil.<br>
    <b>Rata-rata</b> = total &divide; {{ $jumlahBulan }} bulan (bulan kosong dihitung 0).<br>
    Order Logistik dari <b>Stokis Jakarta Aktif / Pasif</b> tidak dihitung (hanya transfer stok gudang).<br>
    Stokis Pasif (<b>Semarang, Surabaya, Sragen, Yogyakarta</b>; SKU -SMG, -SBY, -SGN, -YYK) dibaca langsung dari biMBA Shop: dihitung bila status order processing atau completed, bulan menurut tanggal bayar Kasdana (bila belum ada memakai tanggal order).<br>
    @if($status === 'dibayar')
        <b class="oren">Hanya order yang sudah dibayar yang dihitung</b> (status pembayaran SUCCESS, SETTLED atau MANUAL; pesanan cancelled, failed, refunded, on-hold tidak dihitung).
        Tidak dihitung: {{ $ang($tidakOrder) }} order, {{ $ang($tidakQty) }} qty.
    @else
        <b class="oren">Semua order dihitung</b>, termasuk yang belum dibayar, batal, atau refund.
    @endif
</div>

@php
    $adaJual = array_values(array_filter($baris, fn ($x) => (int) $x['total'] > 0));
    usort($adaJual, fn ($x, $y) => [(int) $y['total'], (string) $x['label']] <=> [(int) $x['total'], (string) $y['label']]);
    $banyakN = min(5, count($adaJual));
    $terbanyak = array_slice($adaJual, 0, $banyakN);
    $tersedikit = array_slice(array_reverse($adaJual), 0, $banyakN);
@endphp
@if(count($adaJual))
<table class="rk">
<tbody>
<tr>
<td>
    <table class="rkd">
        <thead>
        <tr class="spacer"><th style="width:5%"></th><th style="width:12%"></th><th style="width:46%"></th><th style="width:17%"></th><th style="width:20%"></th></tr>
        <tr><th class="hij" colspan="5">PRODUK PALING BANYAK TERJUAL</th></tr>
        <tr><th class="hij">#</th><th class="hij">Label</th><th class="hij">Nama</th><th class="hij">Qty</th><th class="hij">Rp</th></tr></thead>
        <tbody>
        @foreach($terbanyak as $i => $x)
            <tr><td style="text-align:center">{{ $i + 1 }}</td><td class="t lb">{{ $x['label'] }}</td><td class="t nm">{{ $x['nama'] }}</td><td class="n"><b>{{ $ang($x['total']) }}</b></td><td class="rpb">{{ $ang($x['nilai']) }}</td></tr>
        @endforeach
        </tbody>
    </table>
</td>
<td>
    <table class="rkd">
        <thead>
        <tr class="spacer"><th style="width:5%"></th><th style="width:12%"></th><th style="width:46%"></th><th style="width:17%"></th><th style="width:20%"></th></tr>
        <tr><th class="mer" colspan="5">PRODUK PALING SEDIKIT TERJUAL</th></tr>
        <tr><th class="mer">#</th><th class="mer">Label</th><th class="mer">Nama</th><th class="mer">Qty</th><th class="mer">Rp</th></tr></thead>
        <tbody>
        @foreach($tersedikit as $i => $x)
            <tr><td style="text-align:center">{{ $i + 1 }}</td><td class="t lb">{{ $x['label'] }}</td><td class="t nm">{{ $x['nama'] }}</td><td class="n"><b>{{ $ang($x['total']) }}</b></td><td class="rpb">{{ $ang($x['nilai']) }}</td></tr>
        @endforeach
        </tbody>
    </table>
</td>
</tr>
</tbody>
</table>
<div style="font-size:7.5pt;color:#555;margin:-6px 0 8px">Peringkat menurut total qty terjual pada rentang ini (dari {{ count($adaJual) }} produk yang ada penjualan).</div>
@endif

<table>
<thead>
    <tr class="spacer">
        <th style="width: {{ $wNo }}%"></th>
        <th style="width: {{ $wLabel }}%"></th>
        <th style="width: {{ $wNama }}%"></th>
        @foreach($kolBulan as $m)<th style="width: {{ $wBulan }}%"></th>@endforeach
        <th style="width: {{ $wTotal }}%"></th>
        <th style="width: {{ $wRata }}%"></th>
    </tr>
    <tr>
        <th>No</th><th>Label</th><th>Nama Produk</th>
        @foreach($kolBulan as $m)<th>{{ $n === 1 ? $namaBulan[$m] : $bln[$m - 1] }}</th>@endforeach
        <th>Total<br>Qty &amp; Rp</th><th>Rata-<br>rata</th>
    </tr>
</thead>
<tbody>
@forelse($baris as $i => $b)
    <tr>
        <td class="c">{{ $i + 1 }}</td>
        <td class="lbl">{{ $b['label'] }}</td>
        <td class="l">{{ $b['nama'] }}</td>
        @foreach($kolBulan as $m)
            @php $v = (int) ($b['bulan'][$m] ?? 0); @endphp
            <td class="{{ $v ? '' : 'kosong' }}">@if($v)<span class="q">{{ $ang($v) }}</span>@if(($b['rp'][$m] ?? 0))<span class="rp">{{ $ang($b['rp'][$m]) }}</span>@endif @else - @endif</td>
        @endforeach
        <td class="ringkas"><span class="q">{{ $ang($b['total']) }}</span>@if($b['nilai'])<span class="rp">{{ $ang($b['nilai']) }}</span>@endif</td>
        <td class="ringkas">@if($b['rata'])<span class="q">{{ $fmtRata($b['rata']) }}</span><span class="rp">{{ $ang($b['rp_rata']) }}</span>@else - @endif</td>
    </tr>
@empty
    <tr><td colspan="{{ 5 + $n }}" class="c">Tidak ada data.</td></tr>
@endforelse
@if(count($baris))
    <tr class="total">
        <td colspan="3" style="text-align:right">Total</td>
        @foreach($kolBulan as $m)<td>@if($totalBulan[$m])<span class="q">{{ $ang($totalBulan[$m]) }}</span>@else - @endif</td>@endforeach
        <td><span class="q">{{ $ang(array_sum($totalBulan)) }}</span></td>
        <td><span class="q">{{ $fmtRata($jumlahRata) }}</span></td>
    </tr>
@endif
</tbody>
</table>

@if(count($baris))
<div style="page-break-inside: avoid; margin-top: 14px;">
<div style="font-size: 11pt; font-weight: bold; margin-bottom: 5px;">Rincian Total per Bulan &mdash; {{ $labelTotal }}</div>
<table class="tot">
<thead>
    <tr class="spacer"><th style="width: 24%"></th><th style="width: 20%"></th><th style="width: 28%"></th></tr>
    <tr><th>Bulan</th><th>Total Qty</th><th>Total Rp (nilai penjualan)</th></tr>
</thead>
<tbody>
@foreach($kolBulan as $m)
    <tr>
        <td class="b">{{ $namaBulan[$m] }}</td>
        <td class="q2">{{ ($totalBulan[$m] ?? 0) ? $ang($totalBulan[$m]) : '-' }}</td>
        <td class="r2">{{ ($totalRp[$m] ?? 0) ? 'Rp ' . $ang($totalRp[$m]) : '-' }}</td>
    </tr>
@endforeach
    <tr class="gt">
        <td class="b">Total {{ $labelTotal }}</td>
        <td class="q2">{{ $ang(array_sum($totalBulan)) }}</td>
        <td class="r2">Rp {{ $ang($totalNilai) }}</td>
    </tr>
    <tr class="gt2">
        <td class="b">Rata-rata per bulan</td>
        <td class="q2">{{ $jumlahRata ? $fmtRata($jumlahRata) : '-' }}</td>
        <td class="r2">{{ $jumlahRata ? 'Rp ' . $ang($totalRpRata) : '-' }}</td>
    </tr>
</tbody>
</table>
</div>
@endif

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
