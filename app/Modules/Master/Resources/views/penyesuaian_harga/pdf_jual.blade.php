<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Quotation Harga Jual</title>
<style>
    @page { margin: 20px 28px 32px 28px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #111; }
    .merek { font-size: 11pt; font-weight: bold; color: #E85D2A; margin: 0 0 4px; }
    h1 { font-size: 13pt; margin: 0 0 3px; }
    .sub { color: #555; margin-bottom: 8px; font-size: 8pt; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.ringkas { margin-bottom: 8px; }
    .catatan { font-size: 8pt; color: #333; line-height: 1.45; margin: 4px 0 8px; }
    table.ringkas td { border: 1px solid #cfcfcf; text-align: center; padding: 5px 4px; font-size: 9pt; }
    table.ringkas .judul { color: #555; font-size: 7.5pt; }
    table.ringkas .nilai { font-size: 11pt; font-weight: bold; }
    th { background: #162749; color: #fff; padding: 5px 4px; text-align: center; vertical-align: middle; font-size: 8.5pt; }
    tr.spacer th { padding: 0; border: 0; height: 0; line-height: 0; font-size: 0; background: transparent; }
    th.l, td.l { text-align: left; }
    td.c { text-align: center; }
    td { padding: 3px 3px; text-align: right; font-size: 8.5pt; white-space: nowrap; }
    td.l { white-space: normal; }
    tr.grup td { background: #f1f1f1; font-weight: bold; text-align: left; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    .merah { color: #c00000; font-weight: bold; }
    th.g { border-left: 1px solid #ffffff; }
    td.g { border-left: 1px solid #888888; }
    td { border: 1px solid #c8c8c8; }
    th { border: 1px solid #44557a; }
    td.nomor { text-align: center; }
    .kecil { color: #777; font-size: 6.5pt; font-weight: normal; line-height: 1.1; white-space: nowrap; }
    table.status { margin-bottom: 8px; table-layout: fixed; }
    table.status th { text-align: center; font-size: 9pt; border: 1px solid #44557a; }
    table.status td { width: 50%; border: 1px solid #c8c8c8; text-align: center; padding: 6px 4px; font-size: 9pt; }
    table.status .jumlah { font-size: 12pt; font-weight: bold; margin-top: 2px; }
</style>
</head>
<body>
@php
    $rp = fn ($v) => $v === null ? '-' : 'Rp ' . number_format((float) $v, 0, ',', '.');
    $tglBerlaku = ($batch->berlaku_mulai ?? $batch->created_at)->translatedFormat('j F Y');
    // hanya tahun harga di bawah setiap nominal (tanpa tanggal Rilis / Berlaku)
    $ket = fn (?array $k) => new \Illuminate\Support\HtmlString($k
        ? '<div class="kecil">Harga ' . e($k['tahun']) . '</div>'
        : '');
    // Konfirmasi ACC Jual: true = disesuaikan, false = tidak disesuaikan, null = belum diputuskan
    $cekSesuai = function ($r) use ($batch, $produk, $sudah26) {
        if ($r->diterapkan_pada || (($sudah26[$r->id] ?? false) && $batch->status === 'dipublikasi' && ! $r->ditolak_jual_pada)) {
            return true;
        }
        if ($r->ditolak_jual_pada) {
            return false;
        }

        return $batch->status === 'ditolak' || ($batch->status === 'dipublikasi' && isset($produk[$r->id])) ? false : null;
    };
    // judul dokumen tanpa tambahan "- Dokumen awal ... | Berlaku mulai ..."
    $judulPendek = $batch ? trim(preg_split('/\s*\|\s*|\s+[-–—]\s*Dokumen\b/iu', $batch->namaTampil())[0]) : '';
@endphp
<div class="merek">biMBA-AIUEO Logistik</div>
<h1>Quotation Harga Jual &mdash; {{ $judulPendek }}</h1>
<div class="sub">
    No RA {{ $batch->no_ra ?: '#' . $batch->id }} &middot; Supplier {{ $batch->supplier->nama_supplier ?? '-' }} &middot; Berlaku mulai {{ $tglBerlaku }}
    @if($batch->nomor_surat) &middot; Surat {{ $batch->nomor_surat }} @endif
    @if($batch->tanggal_surat) ({{ $batch->tanggal_surat->format('d/m/Y') }}) @endif
    @if(request('kelompok') === 'modul') &middot; <b>Filter: Modul</b> @elseif(request('kelompok') === 'lainnya') &middot; <b>Filter: Selain Modul</b> @endif
    @if(request('selisih') === 'naik') &middot; <b>Filter: Lebih tinggi dari harga saat ini</b> @elseif(request('selisih') === 'turun') &middot; <b>Filter: Lebih rendah dari harga saat ini</b> @endif
    &middot; harga jual per satuan
</div>
@php
    $pb = $batch->pembulatan();
    $fmtR = fn ($n) => number_format($n, 0, ',', '.');
    $fmtPct = fn ($v) => $v === null ? '-' : ($v > 0 ? '+' : ($v < 0 ? '&minus;' : '')) . number_format(abs($v), 2, ',', '.') . '%';
@endphp
<div class="catatan">
    <b>Keterangan:</b><br>
    Selisih = Harga Jual Bulat Penyesuaian &minus; Harga Jual Saat Ini.<br>
    Penyesuaian (%) = Selisih &divide; Harga Jual Saat Ini &times; 100 (Contoh: Rp 4.000 &minus; Rp 3.220 = +Rp 780; Rp 780 &divide; Rp 3.220 = +24,22%).<br>
    
    @if($pb === 0)
        Pembulatan: tidak digunakan, sehingga Harga Jual Bulat sama dengan Harga Jual Normal.<br>
    @else
        Pembulatan: harga jual dibulatkan ke Rp {{ $fmtR($pb) }} terdekat per satuan. Jika sisanya Rp {{ $fmtR($pb / 2) }} atau lebih, dibulatkan ke atas; jika kurang, dibulatkan ke bawah.<br>
        Contoh pembulatan: {{ $fmtR(floor(3.35 * $pb)) }} &rarr; {{ $fmtR(3 * $pb) }}; {{ $fmtR(floor(3.499 * $pb)) }} &rarr; {{ $fmtR(3 * $pb) }}; {{ $fmtR(3.5 * $pb) }} &rarr; {{ $fmtR(4 * $pb) }}.<br>
    @endif
    @if($batch->hargaTambahan() > 0)
        Harga tambahan: + Rp {{ $fmtR($batch->hargaTambahan()) }} per satuan, ditambahkan setelah harga dibulatkan (mis. 4.000 + 500 = 4.500).<br>
    @endif
    Harga Jual Normal = sebelum dibulatkan; Harga Jual Bulat = sesudah dibulatkan.<br>
    <b>Keterangan Status ACC:</b><br>
    Konfirmasi <span style="color:#1a7f37">&#10003;</span> = sudah dikonfirmasi.<br>
    Penyesuaian <span style="color:#1a7f37">&#10003;</span> = disetujui, harga disesuaikan (memakai Harga Jual Penyesuaian).<br>
    Penyesuaian <span style="color:#c00000">&#10007;</span> = ditolak, harga tidak disesuaikan (memakai Harga Jual Saat Ini).<br>
    Penyesuaian - = belum diputuskan.<br>
@if(false) {{-- disembunyikan dulu --}}
    <span style="color:#1a7f37">&#9650; hijau = naik</span>, <span style="color:#d32f2f">&#9660; merah = turun</span>.
@endif
</div>
@if(false) {{-- tabel ringkasan naik/turun disembunyikan dulu --}}
@php $rs = $ringkasSelisih; $fmtRp = fn ($x) => 'Rp ' . number_format(abs($x), 0, ',', '.'); @endphp
<table class="ringkas">
    <tr>
        <td><div class="judul">Lebih tinggi dari harga jual saat ini</div><div class="nilai" style="color:#1a7f37">&#9650; {{ $rs['naik'] }} produk</div></td>
        <td><div class="judul">Lebih rendah dari harga jual saat ini</div><div class="nilai" style="color:#d32f2f">&#9660; {{ $rs['turun'] }} produk</div></td>
        <td><div class="judul">Sama dengan harga jual saat ini</div><div class="nilai" style="color:#555">{{ $rs['sama'] }} produk</div></td>
        <td><div class="judul">Total produk</div><div class="nilai" style="color:#162749">{{ $rs['naik'] + $rs['turun'] + $rs['sama'] }} produk</div></td>
    </tr>
    <tr>
        <td><div class="judul">Rata-rata kenaikan (produk naik)</div><div class="nilai" style="color:#1a7f37">&#9650; {!! $fmtPct($rs['rata_naik_pct']) !!}</div></td>
        <td><div class="judul">Rata-rata penurunan (produk turun)</div><div class="nilai" style="color:#d32f2f">&#9660; {!! $fmtPct($rs['rata_turun_pct']) !!}</div></td>
        <td><div class="judul">Rata-rata seluruh produk</div><div class="nilai" style="color:#162749">{!! $fmtPct($rs['rata_semua_pct']) !!}</div></td>
        <td><div class="judul">Pembulatan harga jual</div><div class="nilai" style="color:#162749">{{ $pb === 0 ? 'Tanpa pembulatan' : 'Rp ' . $fmtR($pb) }}</div></td>
    </tr>
</table>
@endif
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
@php
    $rows = $rows->sortBy(fn ($x) => ($jual[$x->id]['modul'] ?? false) ? 0 : 1)->values();
    $kelompokRows = $rows->groupBy(fn ($x) => ($jual[$x->id]['modul'] ?? false) ? 'Modul' : 'Selain Modul');
@endphp
{{-- Satu tabel untuk semua kelompok (sama seperti PDF Beli): kelompok berikutnya langsung menyambung, tanpa halaman baru --}}
<table>
@include('master::penyesuaian_harga.pdf_jual_head')
<tbody>
@forelse($kelompokRows as $labelGrup => $barisGrup)
    @php $nomor = 0; @endphp
        <tr class="grup"><td colspan="13">{{ $labelGrup }} <span style="font-weight:normal; color:#555">| (harga jual = harga beli &times; {{ number_format($labelGrup === 'Modul' ? $batch->pengaliModul() : $batch->pengaliLain(), 2, ',', '.') }}@if($batch->hargaTambahan() > 0) + Rp {{ number_format($batch->hargaTambahan(), 0, ',', '.') }}@endif)</span></td></tr>
    @foreach($barisGrup as $r)
        @php $nomor++; @endphp
        @php
            $p = $produk[$r->id] ?? null;
            $j = $jual[$r->id];
            $lama = $j['lama_satuan']; $baru = $j['baru_satuan'];
            $selisih = ($lama !== null && $baru !== null) ? $baru - $lama : null;
            $persen = ($lama !== null && $lama > 0 && $baru !== null) ? (($baru - $lama) / $lama) * 100 : null;
            $warnaSel = $selisih === null || $selisih == 0 ? '#6b7280' : ($selisih > 0 ? '#1a7f37' : '#d32f2f');
            $panahSel = $selisih === null || $selisih == 0 ? '' : ($selisih > 0 ? '▲ ' : '▼ ');
            $warnaPct = $persen === null || round($persen, 2) == 0 ? '#6b7280' : ($persen > 0 ? '#1a7f37' : '#d32f2f');
            $panahPct = $persen === null || round($persen, 2) == 0 ? '' : ($persen > 0 ? '▲ ' : '▼ ');
        @endphp
        <tr>
            <td class="nomor">{{ $nomor }}</td>
            <td class="l">{{ $r->nama }}@if($p)<div class="kecil" style="white-space:normal">{{ $p->name }} ({{ $p->label }})</div>@endif</td>
            <td class="l" style="font-size:7.5pt; word-wrap:break-word">{{ $p ? ($p->sku ?: ($p->label ?: '-')) : '-' }}</td>
            <td class="g">{{ $rp($j['beli_lama']) }}@if($j['beli_lama'] !== null){{ $ket($ketHarga[$r->id]['beli_lama'] ?? null) }}@endif</td>
            <td>{{ $rp($lama) }}@if($lama !== null){{ $ket($ketHarga[$r->id]['jual_lama'] ?? null) }}@endif</td>
            <td class="g"><b>{{ $rp($r->harga_2026) }}</b>{{ $ket($ketHarga[$r->id]['beli_baru'] ?? null) }}</td>
            <td>@if($j['asli_satuan'] === null || ($j['manual'] ?? false)) - @else Rp {{ rtrim(rtrim(number_format($j['asli_satuan'], 2, ',', '.'), '0'), ',') }}{{ $ket($ketHarga[$r->id]['jual_baru'] ?? null) }}@endif</td>
            <td><b>{{ $rp($baru) }}</b>@if($baru !== null){{ $ket($ketHarga[$r->id]['jual_baru'] ?? null) }}@endif</td>
            <td class="g" style="color:{{ $warnaSel }}; font-weight:bold; font-size:8pt">{{ $selisih === null ? '-' : $panahSel . ($selisih > 0 ? '+' : ($selisih < 0 ? '−' : '')) . 'Rp ' . number_format(abs($selisih), 0, ',', '.') }}</td>
            <td style="color:{{ $warnaPct }}">{{ $persen === null ? '-' : $panahPct . ($persen > 0 ? '+' : '') . number_format($persen, 2, ',', '.') . '%' }}</td>
            @php $sesuai = $cekSesuai($r); @endphp
            <td class="c g" style="font-size: 11pt;"><span style="color:#1a7f37">&#10003;</span></td>
            <td class="c" style="font-size: 11pt;">
                @if($sesuai === true) <span style="color:#1a7f37">&#10003;</span>
                @elseif($sesuai === false) <span style="color:#c00000">&#10007;</span>
                @else -
                @endif
            </td>
            <td class="l g" style="font-size:7.5pt; padding-left:5px">
                @if($sesuai === true) Harga Jual Penyesuaian
                    @if($baru !== null)<br><b>{{ $rp($baru) }}</b>{{ $ket($ketHarga[$r->id]['jual_baru'] ?? null) }}@endif
                @elseif($sesuai === false) Harga Jual Saat Ini
                    @if($lama !== null)<br><b>{{ $rp($lama) }}</b>{{ $ket($ketHarga[$r->id]['jual_lama'] ?? null) }}@endif
                @elseif(! $p) Produk belum ketemu
                @else -
                @endif
            </td>
        </tr>
    @endforeach
@empty
    <tr><td colspan="13" class="l">Tidak ada data.</td></tr>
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
