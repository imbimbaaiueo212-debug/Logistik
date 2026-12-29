<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Quotation Harga Beli</title>
<style>
    @page { margin: 24px 28px 32px 28px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #111; }
    h1 { font-size: 13pt; margin: 0 0 3px; }
    .sub { color: #555; margin-bottom: 8px; font-size: 8pt; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #162749; color: #fff; padding: 5px 4px; text-align: right; font-size: 8.5pt; }
    th.l, td.l { text-align: left; }
    td { padding: 3px 4px; border-bottom: 1px solid #ddd; text-align: right; font-size: 9pt; }
    tr.grup td { background: #f1f1f1; font-weight: bold; text-align: left; }
    th.g { border-left: 1px solid #ffffff; }
    /* garis tepi kiri dan kanan tabel */
    th.awal, td.awal { border-left: 1px solid #888888; }
    th.akhir, td.akhir { border-right: 1px solid #888888; }
    td.g { border-left: 1px solid #888888; }
    .merah { color: #c00000; font-weight: bold; }
    .kecil { color: #777; font-size: 6.5pt; font-weight: normal; line-height: 1.1; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    .catatan { font-size: 8pt; color: #333; line-height: 1.45; margin: 4px 0 8px; }
    table.status { margin-bottom: 8px; table-layout: fixed; }
    table.status th { text-align: center; font-size: 9pt; border: 1px solid #44557a; }
    table.status td { width: 50%; border: 1px solid #c8c8c8; text-align: center; padding: 6px 4px; font-size: 9pt; }
    table.status .jumlah { font-size: 12pt; font-weight: bold; margin-top: 2px; }
</style>
</head>
<body>
@php
    $rp = fn ($v) => $v === null ? '-' : 'Rp ' . number_format((float) $v, 0, ',', '.');
    $pct = fn ($v) => $v === null ? '-' : ($v > 0 ? '+' : '') . number_format($v, 2, ',', '.') . '%';
    // hanya tahun harga di bawah setiap nominal (tanpa tanggal Rilis / Berlaku)
    $ket = fn (?array $k) => new \Illuminate\Support\HtmlString($k
        ? '<div class="kecil">Harga ' . e($k['tahun']) . '</div>'
        : '');
    // Konfirmasi ACC Beli: true = disesuaikan, false = tidak disesuaikan, null = belum diputuskan
    $cekSesuai = function ($r) use ($batch, $produk, $sudah26) {
        if ($r->beliSudahMasuk() || (($sudah26[$r->id] ?? false) && ! $batch->isMenunggu() && $batch->status !== 'ditolak')) {
            return true;
        }
        if ($r->ditolak_beli_pada) {
            return false;
        }

        return $batch->status === 'ditolak' || ($batch->status === 'dipublikasi' && isset($produk[$r->id])) ? false : null;
    };
    // judul dokumen tanpa tambahan "- Dokumen awal ... | Berlaku mulai ..."
    $judulPendek = $batch ? trim(preg_split('/\s*\|\s*|\s+[-–—]\s*Dokumen\b/iu', $batch->namaTampil())[0]) : '';
@endphp
<h1>Quotation Harga Beli{{ $batch ? ' — ' . $judulPendek : '' }}</h1>
<div class="sub">
    @if($batch)
        No RA {{ $batch->no_ra ?: '#' . $batch->id }} &middot; Supplier {{ $batch->supplier->nama_supplier ?? '-' }}
        @if($batch->nomor_surat) &middot; Surat {{ $batch->nomor_surat }} @endif
        @if($batch->tanggal_surat) ({{ $batch->tanggal_surat->format('d/m/Y') }}) @endif
    @else
        Belum ada import
    @endif
    &middot; dicetak {{ now()->format('d/m/Y H:i') }}
</div>
<div class="catatan">
    <b>Keterangan:</b><br>
    Selisih = Harga Penyesuaian &minus; Harga Saat Ini.<br>
    Penyesuaian (%) = Selisih &divide; Harga Saat Ini &times; 100 (Contoh: Rp 2.320 &minus; Rp 2.158 = +Rp 162; Rp 162 &divide; Rp 2.158 = +7,50%).<br>
    <b>Keterangan Status ACC:</b><br>
    Konfirmasi <span style="color:#1a7f37">&#10003;</span> = sudah dikonfirmasi.<br>
    Penyesuaian <span style="color:#1a7f37">&#10003;</span> = disetujui, harga disesuaikan (memakai Harga Beli Penyesuaian).<br>
    Penyesuaian <span style="color:#c00000">&#10007;</span> = ditolak, harga tidak disesuaikan (memakai Harga Beli Saat Ini).<br>
    Penyesuaian - = belum diputuskan.<br>
</div>
@php $adaPrat = ! empty($prat); @endphp
@php
    // jumlah produk yang sudah diputuskan, dari baris yang tampil di PDF ini
    $hasilCek = collect($rows)->map($cekSesuai);
    $jmlSesuai = $hasilCek->filter(fn ($v) => $v === true)->count();
    $jmlTidak  = $hasilCek->filter(fn ($v) => $v === false)->count();
@endphp
<table class="status">
    <tr><th colspan="2">Status ACC &amp; Keterangan ACC</th></tr>
    <tr>
        <td>Terkonfirmasi &amp; disesuaikan <span style="color:#1a7f37">&#10003;</span><div class="jumlah" style="color:#1a7f37">{{ $jmlSesuai }} produk</div></td>
        <td>Terkonfirmasi &amp; tidak disesuaikan <span style="color:#c00000">&#10007;</span><div class="jumlah" style="color:#c00000">{{ $jmlTidak }} produk</div></td>
    </tr>
</table>
<table class="utama">
    <thead>
        <tr>
            <th rowspan="2" class="l awal">No</th>
            <th rowspan="2" class="g l">Nama<br>Produk</th>
            <th rowspan="2" class="g l">SKU</th>
            <th rowspan="2" class="g">Harga<br>Saat&nbsp;Ini</th>
            <th rowspan="2" class="g">Harga<br>Penyesuaian</th>
            <th rowspan="2" class="g">Selisih</th>
            <th rowspan="2" class="g">Penyesuaian<br>(%)</th>
            @if($adaPrat)<th rowspan="2" class="g">Pratinjau<br>({{ ($persenPdf > 0 ? '+' : '') . rtrim(rtrim(number_format($persenPdf, 2, ',', '.'), '0'), ',') }}%)</th>@endif
            <th colspan="2" class="g" style="text-align:center; border-bottom:1px solid #ffffff">Status ACC</th>
            <th rowspan="2" class="g l akhir">Keterangan<br>ACC</th>
        </tr>
        <tr>
            <th class="g" style="text-align:center; font-size:7.5pt">Konfirmasi</th>
            <th class="g" style="text-align:center; font-size:7.5pt">Penyesuaian</th>
        </tr>
    </thead>
    <tbody>
    @php $grupSebelum = null; @endphp
    @forelse($rows as $r)
        @if($grupSebelum !== $r->grup)
            @php $grupSebelum = $r->grup; @endphp
            <tr class="grup"><td class="awal akhir" colspan="{{ $adaPrat ? 11 : 10 }}">{{ $r->grup }}</td></tr>
        @endif
        @php
            $p = $produk[$r->id] ?? null;
            $h24 = (float) $r->harga_2024; $h26 = (float) $r->harga_2026;
            $naikPdf = $h24 > 0 ? (($h26 - $h24) / $h24) * 100 : null;

            $sesuai = $cekSesuai($r);
        @endphp
        <tr>
            <td class="l awal">{{ $loop->iteration }}</td>
            <td class="g l">{{ $r->nama }}@if($p)<div class="kecil">{{ $p->name }} ({{ $p->label }})</div>@endif</td>
            <td class="g l" style="font-size:8pt; white-space:nowrap">{{ $p ? ($p->sku ?: ($p->label ?: '-')) : '-' }}</td>
            <td class="g">{{ $rp($h24) }}{{ $ket($ketHarga[$r->id]['dokumen'] ?? null) }}</td>
            <td class="g"><b>{{ $rp($h26) }}</b>{{ $ket($ketHarga[$r->id]['beli_baru'] ?? null) }}
                @if($r->harga_2026_asli !== null)<div class="kecil">dihitung persen; dokumen: {{ $rp((float) $r->harga_2026_asli) }}</div>@endif
            </td>
            <td class="g" style="white-space:nowrap; color: {{ $h26 > $h24 ? '#1a7f37' : ($h26 < $h24 ? '#c00000' : '#888') }}">{{ (round($h26 - $h24) > 0 ? '+' : (round($h26 - $h24) < 0 ? '−' : '')) . 'Rp ' . number_format(abs($h26 - $h24), 0, ',', '.') }}</td>
            <td class="g" style="white-space:nowrap">{{ $pct($naikPdf) }}</td>
            @if($adaPrat)
                @php $pv = $prat[$r->id] ?? null; @endphp
                <td class="g"><b>{{ $pv === null ? '-' : $rp($pv) }}</b></td>
            @endif
            <td class="g" style="text-align:center; font-size: 11pt;"><span style="color:#1a7f37">&#10003;</span></td>
            <td class="g" style="text-align:center; font-size: 11pt;">
                @if($sesuai === true) <span style="color:#1a7f37">&#10003;</span>
                @elseif($sesuai === false) <span style="color:#c00000">&#10007;</span>
                @else -
                @endif
            </td>
            <td class="g l akhir" style="font-size: 8pt;">
                @if($sesuai === true) Harga Beli Penyesuaian
                    <br><b>{{ $rp($h26) }}</b>{{ $ket($ketHarga[$r->id]['beli_baru'] ?? null) }}
                @elseif($sesuai === false) Harga Beli Saat Ini
                    <br><b>{{ $rp($h24) }}</b>{{ $ket($ketHarga[$r->id]['dokumen'] ?? null) }}
                @elseif(! $p) Produk belum ketemu
                @else -
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ $adaPrat ? 11 : 10 }}" class="l awal akhir">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
</table>
<script type="text/php">
    if (isset($pdf)) {
        $font  = $fontMetrics->get_font('DejaVu Sans', 'normal');
        $size  = 8;
        $warna = [0.35, 0.35, 0.35];
        $y     = $pdf->get_height() - 22;
        $lebarKanan = $fontMetrics->get_text_width('Halaman 99 dari 99', $font, $size);

        $pdf->line(28, $y - 6, $pdf->get_width() - 28, $y - 6, [0.75, 0.75, 0.75], 0.5);
        $pdf->page_text(28, $y, 'Dibuat {{ now()->format('d/m/Y H:i') }}', $font, $size, $warna);
        $pdf->page_text($pdf->get_width() - 28 - $lebarKanan, $y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, $size, $warna);
    }
</script>
</body>
</html>
