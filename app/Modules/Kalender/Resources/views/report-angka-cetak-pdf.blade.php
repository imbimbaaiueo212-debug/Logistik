<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Report Angka Cetak Kalender</title>
<style>
    @page { margin: 22px 24px 34px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #111; }
    .merek { font-size: 11pt; font-weight: bold; color: #E85D2A; margin: 0 0 4px; }
    h1 { font-size: 14pt; margin: 0 0 3px; }
    .sub { color: #555; font-size: 8.5pt; margin-bottom: 8px; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.kartu td { border: 1px solid #d1d5db; background: #f9fafb; padding: 6px 8px; text-align: left; vertical-align: top; }
    table.kartu .jud { font-size: 7.5pt; color: #6b7280; }
    table.kartu .nil { font-size: 14pt; font-weight: bold; color: #111; }
    table.kartu .oren { color: #E85D2A; }
    tr.spacer th { padding: 0; border: 0; height: 0; line-height: 0; font-size: 0; background: transparent; }
    th { background: #162749; color: #fff; padding: 5px 4px; font-size: 8.5pt; border: 1px solid #44557a; text-align: right; vertical-align: middle; }
    th.l { text-align: left; }
    td { padding: 4px 5px; font-size: 9pt; border: 1px solid #d1d5db; text-align: right; white-space: nowrap; }
    td.l { text-align: left; white-space: normal; }
    td.kode { text-align: left; font-weight: bold; white-space: nowrap; }
    td.anak { padding-left: 16px; }
    td.nol { color: #bbb; }
    td.tot { font-weight: bold; border-left: 2px solid #9ca3af; }
    td.sel { font-weight: bold; color: #c2410c; }
    tr.sub td { background: #EADFC4; font-weight: bold; }
    tr.judul td { background: #28447F; color: #fff; font-size: 8pt; font-weight: bold; text-align: left; letter-spacing: 0.5px; }
    tr { page-break-inside: avoid; }
    tr.gt td { background: #e5e7eb; font-weight: bold; font-size: 10pt; }
    .ket { border: 1px solid #d1d5db; background: #f9fafb; padding: 5px 8px; margin: 8px 0; font-size: 7.8pt; color: #374151; line-height: 1.55; }
    .peringatan { border: 1px solid #fcd34d; background: #fffbeb; color: #92400e; padding: 4px 8px; margin-bottom: 6px; font-size: 7.8pt; }
</style>
</head>
<body>
@php
    $fmt = fn ($v) => number_format((float) $v, 0, ',', '.');
    $tglId = function ($t) { return $t ? \Carbon\Carbon::parse($t)->format('d/m/Y') : '...'; };
    $kolP1 = $filter['semua_tanggal'] ? 'Semua tanggal' : 'Periode 1';
    $blok = [['rows' => $report['rows_aktif'], 'judul' => null], ['rows' => $report['rows_pasif'], 'judul' => 'Unit Pasif (P) - SOUV']];
@endphp
<div class="merek">biMBA-AIUEO Logistik</div>
<h1>Report Angka Cetak Kalender &mdash; {{ $report['edisi'] }}</h1>
<div class="sub">
    @if(! $filter['semua_tanggal'])
        Periode 1: {{ $tglId($filter['p1_dari']) }} - {{ $tglId($filter['p1_sampai']) }}
        &middot; Periode 2: {{ $tglId($filter['p2_dari']) }} - {{ $tglId($filter['p2_sampai']) }}
        &middot;
    @endif
    Dibuat {{ now()->format('d/m/Y H:i') }}
</div>

<table class="kartu">
    <tr>
        <td><div class="jud">Total A (Unit Aktif)</div><div class="nil">{{ $fmt($report['total_aktif']) }}</div></td>
        <td><div class="jud">Total P (Unit Pasif)</div><div class="nil">{{ $fmt($report['total_pasif']) }}</div></td>
        <td><div class="jud">Grand Total</div><div class="nil oren">{{ $fmt($report['grand_total']) }}</div></td>
        <td><div class="jud">Edisi</div><div class="nil">{{ $report['edisi'] }}</div></td>
    </tr>
</table>

<div style="height: 8px"></div>
@if($filter['semua_tanggal'])
    <div class="peringatan">Rentang tanggal Periode 1 dan Periode 2 belum diisi: seluruh order berstatus processing dimasukkan ke kolom pertama.</div>
@endif
@if(($report['manual_menunggu'] ?? 0) > 0)
    <div class="peringatan">{{ $fmt($report['manual_menunggu']) }} qty Create Manual (unit aktif) masih on-hold, belum ada di biMBA Shop dan Kasdana, sehingga belum dihitung.</div>
@endif

<table>
<thead>
    <tr class="spacer">
        <th style="width: 7%"></th><th style="width: 29%"></th>
        <th style="width: 8.5%"></th><th style="width: 8.5%"></th><th style="width: 8.5%"></th><th style="width: 7%"></th>
        <th style="width: 9%"></th><th style="width: 8.5%"></th><th style="width: 7%"></th><th style="width: 7%"></th>
    </tr>
    <tr>
        <th class="l">Kode</th><th class="l">Kategori Pemesanan</th>
        <th>{{ $kolP1 }}</th><th>Order LG</th><th>Periode 2</th><th>SOUV</th>
        <th>TOTAL</th><th>Order Shop</th><th>Selisih</th><th>Selisih LG</th>
    </tr>
</thead>
<tbody>
@foreach($blok as $b)
    @if($b['judul'])
        <tr class="judul"><td colspan="10">{{ $b['judul'] }}</td></tr>
    @endif
    @foreach($b['rows'] as $row)
        @php
            $shop = $row['shop'];
            $selisih = $shop === null ? null : $shop - ($row['p1'] + $row['p2']);
            $lgQty = $row['lg'] ?? null;
            $selisihLg = ($lgQty === null || $lgQty == 0 || $shop === null) ? null : $lgQty - $shop;
        @endphp
        <tr class="{{ $row['subtotal'] ? 'sub' : '' }}">
            <td class="kode">{{ $row['kode'] }}</td>
            <td class="l {{ $row['level'] ? 'anak' : '' }}">{{ $row['label'] }}@if($row['catatan']) <span style="font-size:7pt;color:#6b7280">({{ $row['catatan'] }})</span>@endif</td>
            <td class="{{ $row['p1'] == 0 ? 'nol' : '' }}">{{ $fmt($row['p1']) }}</td>
            <td class="{{ ($lgQty ?? 0) == 0 ? 'nol' : '' }}">{{ $lgQty === null ? '' : $fmt($lgQty) }}</td>
            <td class="{{ $row['p2'] == 0 ? 'nol' : '' }}">{{ $fmt($row['p2']) }}</td>
            <td class="{{ $row['souv'] == 0 ? 'nol' : '' }}">{{ $fmt($row['souv']) }}</td>
            <td class="tot {{ $row['total'] > 0 ? '' : 'nol' }}">{{ $fmt($row['total']) }}</td>
            <td class="{{ ($shop ?? 0) == 0 ? 'nol' : '' }}">{{ $shop === null ? '' : $fmt($shop) }}</td>
            <td class="{{ $selisih === null || $selisih === 0 ? 'nol' : 'sel' }}">{{ $selisih === null ? '' : $fmt($selisih) }}</td>
            <td class="{{ $selisihLg === null || $selisihLg === 0 ? 'nol' : 'sel' }}">{{ $selisihLg === null ? '' : ($selisihLg > 0 ? '+' : '') . $fmt($selisihLg) }}</td>
        </tr>
    @endforeach
@endforeach
    <tr class="gt">
        <td colspan="6" style="text-align:left">Grand Total Pemesanan</td>
        <td class="tot">{{ $fmt($report['grand_total']) }}</td>
        <td colspan="3"></td>
    </tr>
</tbody>
</table>

<div class="ket">
    <b>Keterangan:</b>
    Kode A = qty order biMBA Shop berstatus processing per kode stokis di SKU, dipecah menurut tanggal order di dalam rentang periode (sama seperti rumus SUMIFS di Excel).
    Order on-hold yang sudah SETTLED / SUCCESS di Casdana otomatis menjadi processing. SOUV = PUW dan Unit Pasif.
    Order Shop = order biMBA Shop yang sudah dibayar (on-hold tidak dihitung). Selisih = Order Shop dikurangi (Periode 1 + Periode 2), yaitu order yang tanggalnya di luar periode.
</div>

<script type="text/php">
    if (isset($pdf)) {
        $font  = $fontMetrics->get_font('DejaVu Sans', 'normal');
        $size  = 8;
        $warna = [0.35, 0.35, 0.35];
        $y     = $pdf->get_height() - 22;
        $lebarKanan = $fontMetrics->get_text_width('Halaman 99 dari 99', $font, $size);

        $pdf->line(24, $y - 6, $pdf->get_width() - 24, $y - 6, [0.75, 0.75, 0.75], 0.5);
        $pdf->page_text(24, $y, 'Report Angka Cetak Kalender {{ $report['edisi'] }}', $font, $size, $warna);
        $pdf->page_text($pdf->get_width() - 24 - $lebarKanan, $y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, $size, $warna);
    }
</script>
</body>
</html>
