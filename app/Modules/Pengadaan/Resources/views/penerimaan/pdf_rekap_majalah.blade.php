<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap Saldo Majalah</title>
@php
    // ===== Rekap Majalah: BULAN ke bawah (baris), EDISI ke kanan (kolom) =====
    $namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $bln3 = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $kolBulan = range($dari, $sampai);
    $penuh = ($dari === 1 && $sampai === 12);
    $namaRentang = $dari === $sampai ? $namaBulan[$dari] : $namaBulan[$dari] . ' - ' . $namaBulan[$sampai];
    $labelTotal = ($penuh ? '' : $namaRentang . ' ') . $tahun;
    $pakaiRp = $nilaiBulan !== 'tanpa';
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $LEBAR = 794.0;   // lebar tabel A4 landscape (pt)

    // Urutkan edisi dari nomor terkecil (dari "Majalah Edisi 153 ( Januari 2026 )"), tanpa edisi di belakang
    $edisiNo = function ($b) { return preg_match('/edisi\s+(\d+)/i', (string) $b['nama'], $m) ? (int) $m[1] : PHP_INT_MAX; };
    $edisi = array_values($baris);
    usort($edisi, fn ($x, $y) => [$edisiNo($x), (string) $x['label']] <=> [$edisiNo($y), (string) $y['label']]);
    // Judul kolom: label (M153) + bulan terbit dari nama produk ("Jan 2026")
    $terbit = function ($b) use ($bln3, $namaBulan) {
        if (preg_match('/\(\s*([A-Za-z]+)\s+(\d{4})\s*\)/', (string) $b['nama'], $m)) {
            $i = array_search(strtolower($m[1]), array_map('strtolower', $namaBulan), true);

            return ($i ? $bln3[$i - 1] : $m[1]) . ' ' . $m[2];
        }

        return '';
    };

    // Maksimal 12 edisi per tabel; lebih dari itu dilanjutkan di tabel berikutnya (halaman berikutnya)
    $kelompokEdisi = array_chunk($edisi, 12);
    if (! $kelompokEdisi) { $kelompokEdisi = [[]]; }

    $totalQtyAll = 0; $totalRpAll = 0;
    foreach ($edisi as $b) { $totalQtyAll += (int) $b['total']; $totalRpAll += (float) ($b['nilai_beli'] ?? 0); }

    $em = function (string $t): float {
        $d = preg_match_all('/\d/', $t);
        $p = substr_count($t, '.') + substr_count($t, ',');

        return $d * 0.636 + $p * 0.318 + max(0, mb_strlen($t) - $d - $p) * 0.62;
    };

    $filter = [];
    if ($fSupplier) { $filter[] = 'Supplier: ' . $fSupplier; }
    if ($fEdisiDari || $fEdisiSampai) { $filter[] = 'Edisi: ' . ($fEdisiDari ?: '...') . ' - ' . ($fEdisiSampai ?: '...'); }
    $filter[] = 'Bulan menurut ' . ($bulanMajalah === 'edisi' ? 'bulan edisi' : 'tanggal terima');
@endphp
<style>
    @page { margin: 20px 24px 32px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #111; }
    .merek { font-size: 11pt; font-weight: bold; color: #E85D2A; margin: 0 0 4px; }
    h1 { font-size: 13pt; margin: 0 0 3px; }
    .sub { color: #555; font-size: 8.5pt; margin-bottom: 8px; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th { background: #162749; color: #fff; padding: 6px 4px; text-align: center; vertical-align: middle; font-size: 9.5pt; border: 1px solid #44557a; }
    td { padding: 5px 6px; border: 1px solid #c8c8c8; text-align: center; vertical-align: middle; white-space: nowrap; font-size: 10pt; }
    td.l { text-align: left; font-weight: bold; }
    td.n { text-align: right; padding-right: 10px; }
    td.rp { text-align: right; padding-right: 10px; color: #1e3a8a; }
    td.hb { color: #1e3a8a; }
    td.q { font-weight: bold; text-align: right; padding-right: 10px; }
    tr.sub td { background: #eef2ff; font-weight: bold; }
    tr.total td { background: #e5e7eb; font-weight: bold; }
    tr { page-break-inside: avoid; }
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
<div class="merek">biMBA-AIUEO Logistik</div>
<h1>Rekap Saldo Majalah &mdash; {{ $labelTotal }}</h1>
<div class="sub">
    {{ implode(' · ', $filter) }} &middot; {{ count($edisi) }} edisi &middot; Total diterima: <b>{{ $ang($totalQtyAll) }}</b>
    @if($pakaiRp) &middot; <span style="color:#1e3a8a"><b>Rp {{ $ang($totalRpAll) }}</b></span> @endif
</div>
<div class="ket">
    <b>Cara membaca angka:</b><br>
    <b class="j">Angka hitam tebal</b> = jumlah diterima (qty).<br>
    <span class="biru"><b>Rp</b> (biru tua, kecil di bawah qty)</span> = qty &times; Harga Beli (pembelian).<br>
    Semua nilai Rp di tabel ini diambil dari <b>Harga Beli</b> Master Product.<br>
    Satu baris = satu penerimaan (bulan terima, lalu edisi). Baris <b>Total</b> di bawah dihitung dari semua edisi yang tampil.<br>
    <b class="oren">Hanya penerimaan ber-No Faktur yang dihitung.</b> Baris CANCEL tidak dihitung.
    Tidak dihitung (tanpa No Faktur): {{ number_format($tanpaFakturN ?? 0, 0, ',', '.') }} baris, {{ number_format($tanpaFakturQty ?? 0, 0, ',', '.') }} qty.
</div>


@php
    // Ringkasan: peringkat berdasarkan jumlah diterima (qty) yang ada penerimaannya
    $adaTerima = array_values(array_filter($edisi, fn ($x) => (int) ($x['total'] ?? 0) > 0));
    usort($adaTerima, fn ($x, $y) => [(int) $y['total'], (string) $x['label']] <=> [(int) $x['total'], (string) $y['label']]);
    $banyakN = min(5, count($adaTerima));
    $terbanyak = array_slice($adaTerima, 0, $banyakN);
    $tersedikit = array_slice(array_reverse($adaTerima), 0, $banyakN);
    $tanpaTerima = count($edisi) - count($adaTerima);
@endphp
@if(count($adaTerima))
<table class="rk">
<tbody>
<tr>
<td>
    <table class="rkd">
        <thead><tr class="spacer"><th style="width:5%"></th><th style="width:12%"></th><th style="width:46%"></th><th style="width:17%"></th><th style="width:20%"></th></tr>
        <tr><th class="hij" colspan="5">EDISI PALING BANYAK DITERIMA</th></tr>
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
        <tr><th class="mer" colspan="5">EDISI PALING SEDIKIT DITERIMA</th></tr>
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
<div style="font-size:7.5pt;color:#555;margin:-6px 0 8px">Peringkat menurut total qty diterima pada rentang ini (dari {{ count($adaTerima) }} edisi yang ada penerimaan{{ $tanpaTerima > 0 ? '; ' . $tanpaTerima . ' edisi tanpa penerimaan tidak diperingkat' : '' }}).</div>
@endif

@php
    // susun baris lurus: per bulan, daftar edisi yang diterima pada bulan itu
    $rows = [];
    foreach ($kolBulan as $m) {
        $isi = [];
        foreach ($edisi as $b) {
            $q = (int) ($b['bulan'][$m] ?? 0);
            if ($q) { $isi[] = ['b' => $b, 'q' => $q, 'rp' => $b['rp_beli'][$m] ?? null]; }
        }
        $rows[$m] = $isi;
    }
@endphp
<table>
<thead>
    <tr>
        <th style="width: 15%">Bulan</th>
        <th style="width: 12%">Edisi</th>
        <th style="width: 15%">Terbit</th>
        <th style="width: 18%">Qty</th>
        <th style="width: 15%">Harga Beli</th>
        @if($pakaiRp)<th style="width: 25%">Rp (Qty &times; Harga Beli)</th>@endif
    </tr>
</thead>
<tbody>
@foreach($kolBulan as $m)
    @php $isi = $rows[$m]; @endphp
    @if(count($isi))
        @foreach($isi as $i => $r)
        <tr>
            @if($i === 0)<td class="l" rowspan="{{ count($isi) + (count($isi) > 1 ? 1 : 0) }}">{{ $namaBulan[$m] }}</td>@endif
            <td>{{ $r['b']['label'] }}</td>
            <td>{{ $terbit($r['b']) ?: '-' }}</td>
            <td class="q">{{ $ang($r['q']) }}</td>
            <td class="hb">{{ ($r['b']['beli'] ?? null) !== null ? 'Rp ' . $ang($r['b']['beli']) : '-' }}</td>
            @if($pakaiRp)<td class="rp">{{ $r['rp'] !== null ? $ang($r['rp']) : '-' }}</td>@endif
        </tr>
        @endforeach
        @if(count($isi) > 1)
        <tr class="sub">
            <td colspan="2">Subtotal {{ $namaBulan[$m] }}</td>
            <td class="n">{{ $ang(array_sum(array_column($isi, 'q'))) }}</td>
            <td></td>
            @if($pakaiRp)<td class="rp">{{ $ang(array_sum(array_map(fn ($r) => (float) ($r['rp'] ?? 0), $isi))) }}</td>@endif
        </tr>
        @endif
    @else
        <tr>
            <td class="l">{{ $namaBulan[$m] }}</td>
            <td style="color:#bbb">-</td><td style="color:#bbb">-</td><td style="color:#bbb">-</td><td style="color:#bbb">-</td>
            @if($pakaiRp)<td style="color:#bbb">-</td>@endif
        </tr>
    @endif
@endforeach
    <tr class="total">
        <td class="l" colspan="3">Total {{ $labelTotal }}</td>
        <td class="n">{{ $ang($totalQtyAll) }}</td>
        <td></td>
        @if($pakaiRp)<td class="rp"><b>{{ $ang($totalRpAll) }}</b></td>@endif
    </tr>
</tbody>
</table>

@if(! count($edisi))
    <p>Tidak ada edisi Majalah pada filter ini.</p>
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
