<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap Saldo Penerimaan</title>
<style>
    @page { margin: 20px 24px 32px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #111; }
    .merek { font-size: 11pt; font-weight: bold; color: #E85D2A; margin: 0 0 4px; }
    h1 { font-size: 13pt; margin: 0 0 3px; }
    .sub { color: #555; font-size: 7.5pt; margin-bottom: 8px; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th { background: #162749; color: #fff; padding: 4px 3px; text-align: center; vertical-align: middle; font-size: 7.5pt; border: 1px solid #44557a; }
    tr.spacer th { padding: 0; border: 0; height: 0; line-height: 0; font-size: 0; background: transparent; }
    td { padding: 3px 3px; font-size: 7.5pt; border: 1px solid #c8c8c8; text-align: right; white-space: nowrap; }
    .rp { display: block; font-size: 6pt; color: #444; }
    td.l { text-align: left; white-space: normal; }
    td.c { text-align: center; }
    td.kosong { color: #bbb; }
    tr.total td { background: #e5e7eb; font-weight: bold; }
    .ringkas { background: #f3f4f6; }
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
    $fmtRata = fn ($v) => $v ? rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') : '-';
    $fmtPct = fn ($v) => $v ? number_format($v, 2, ',', '.') . '%' : '-';

    // Lebar kolom (%): angka tetap, sisanya untuk teks
    $wHrg = 5.5; $wNilai = 7.5; $wMargin = 5.5;
    $wBulan = $n <= 4 ? 8 : ($n <= 6 ? 6.2 : ($n <= 8 ? 5.2 : 4.6));
    $wNo = 3.5; $wLabel = 7; $wTotal = 8; $wRata = 7.5; $wPct = 6;
    $dasar = $wNo + $wLabel + $n * $wBulan + $wTotal + $wRata + $wPct;
    // Kolom tambahan hanya jika masih muat: Nilai (rentang <= 8 bulan), lalu Harga satuan, lalu Jenis
    $pakaiNilai = $n <= 8;
    $dasar += $pakaiNilai ? 2 * $wNilai + $wMargin : 0;
    $pakaiRpBulan = $nilaiBulan !== 'tanpa' && $n <= 6; // Rp per bulan hanya untuk rentang pendek
    $pakaiHarga = $pakaiNilai && (100 - $dasar - 2 * $wHrg) >= 20;
    $sisa = 100 - $dasar - ($pakaiHarga ? 2 * $wHrg : 0);
    $pakaiJenis = $sisa >= 30;
    $wNama = $pakaiJenis ? $sisa * 0.6 : $sisa;
    $wJenis = $pakaiJenis ? $sisa * 0.4 : 0;

    $filter = [];
    if ($sumber) { $filter[] = $sumber === 'mba' ? 'Penerimaan MBA' : 'Penerimaan Majalah'; }
    if ($fSupplier) { $filter[] = 'Supplier: ' . $fSupplier; }
    if ($fKategori) { $filter[] = 'Kategori: ' . $fKategori; }
    if ($fJenis) { $filter[] = 'Jenis: ' . $fJenis; }
    if (request('label')) { $filter[] = 'Label: ' . request('label'); }
    if ($fEdisiDari || $fEdisiSampai) { $filter[] = 'Edisi majalah: ' . ($fEdisiDari ?: '...') . ' - ' . ($fEdisiSampai ?: '...'); }
    $filter[] = 'Bulan majalah menurut ' . ($bulanMajalah === 'edisi' ? 'bulan edisi' : 'tanggal terima');
@endphp
<div class="merek">biMBA-AIUEO Logistik</div>
<h1>Rekap Saldo Penerimaan &mdash; {{ $labelTotal }}</h1>
<div class="sub">
    {{ implode(' · ', $filter) }} &middot; {{ count($baris) }} produk<br>
    Rata-rata per bulan = total &divide; {{ $jumlahBulan }} bulan (bulan kosong dihitung 0). % Rata-rata = bagian rata-rata produk dari rata-rata seluruh produk yang tampil. Baris CANCEL tidak dihitung.@if($pakaiRpBulan) Angka kecil di bawah jumlah bulan = Rp dan persentase HRG Beli &amp; Jual ({{ $nilaiBulan === 'beli' ? 'pembelian' : ($nilaiBulan === 'jual' ? 'penjualan' : 'baris pertama pembelian, kedua penjualan') }}).@elseif($nilaiBulan !== 'tanpa') Rp per bulan tidak dimuat di PDF karena rentang bulan lebar; lihat di Excel.@endif@if($pakaiNilai) Nilai = total diterima &times; harga Master (Harga Beli; Harga Jual per satuan = Harga Jual &divide; Isi). % Hrg Beli &amp; Jual = (Nilai Penjualan &minus; Nilai Pembelian) &divide; Nilai Pembelian.@else Nilai dan harga tidak dimuat karena rentang bulan lebar; lihat di Excel.@endif
</div>

<table>
<thead>
    <tr class="spacer">
        <th style="width: {{ $wNo }}%"></th>
        <th style="width: {{ $wLabel }}%"></th>
        <th style="width: {{ $wNama }}%"></th>
        @if($pakaiJenis)<th style="width: {{ $wJenis }}%"></th>@endif
        @if($pakaiHarga)<th style="width: {{ $wHrg }}%"></th><th style="width: {{ $wHrg }}%"></th>@endif
        @foreach($kolBulan as $m)<th style="width: {{ $wBulan }}%"></th>@endforeach
        <th style="width: {{ $wTotal }}%"></th>@if($pakaiNilai)<th style="width: {{ $wNilai }}%"></th><th style="width: {{ $wNilai }}%"></th><th style="width: {{ $wMargin }}%"></th>@endif<th style="width: {{ $wRata }}%"></th><th style="width: {{ $wPct }}%"></th>
    </tr>
    <tr>
        <th>No</th><th>Label</th><th>Nama Produk</th>
        @if($pakaiJenis)<th>Jenis</th>@endif
        @if($pakaiHarga)<th>Harga<br>Beli</th><th>Harga<br>Jual</th>@endif
        @foreach($kolBulan as $m)<th>{{ $n === 1 ? $namaBulan[$m] : $bln[$m - 1] }}</th>@endforeach
        <th>Total</th>@if($pakaiNilai)<th>Nilai<br>Pembelian</th><th>Nilai<br>Penjualan</th><th>% Hrg Beli<br>&amp; Jual</th>@endif<th>Rata-rata<br>per bulan</th><th>% Rata-<br>rata</th>
    </tr>
</thead>
<tbody>
@forelse($baris as $i => $b)
    <tr>
        <td class="c">{{ $i + 1 }}</td>
        <td class="l" style="white-space: nowrap">{{ $b['label'] }}</td>
        <td class="l">{{ $b['nama'] }}</td>
        @if($pakaiJenis)<td class="l">{{ $b['jenis'] }}</td>@endif
        @if($pakaiHarga)
            <td>{{ $b['beli'] !== null ? number_format($b['beli'], 0, ',', '.') : '-' }}</td>
            <td>{{ $b['jual'] !== null ? number_format($b['jual'], 0, ',', '.') : '-' }}</td>
        @endif
        @foreach($kolBulan as $m)
            <td class="{{ ($b['bulan'][$m] ?? 0) ? '' : 'kosong' }}">{{ $fmt($b['bulan'][$m] ?? 0) }}
                @if($pakaiRpBulan && ($b['bulan'][$m] ?? 0))
                    @if(in_array($nilaiBulan, ['beli', 'keduanya'], true) && ($b['rp_beli'][$m] ?? null) !== null)<span class="rp">{{ number_format($b['rp_beli'][$m], 0, ',', '.') }}</span>@endif
                    @if(in_array($nilaiBulan, ['jual', 'keduanya'], true) && ($b['rp_jual'][$m] ?? null) !== null)<span class="rp">{{ number_format($b['rp_jual'][$m], 0, ',', '.') }}</span>@endif
                    @if(($b['pct_bln'][$m] ?? null) !== null)<span class="rp"><b>{{ number_format($b['pct_bln'][$m], 1, ',', '.') }}%</b></span>@endif
                @endif
            </td>
        @endforeach
        <td class="ringkas"><b>{{ $fmt($b['total']) }}</b></td>
        @if($pakaiNilai)
            <td class="ringkas">{{ $b['nilai_beli'] !== null && $b['total'] ? number_format($b['nilai_beli'], 0, ',', '.') : '-' }}</td>
            <td class="ringkas">{{ $b['nilai_jual'] !== null && $b['total'] ? number_format($b['nilai_jual'], 0, ',', '.') : '-' }}</td>
            <td class="ringkas">{{ $b['margin'] !== null && $b['total'] ? number_format($b['margin'], 1, ',', '.') . '%' : '-' }}</td>
        @endif
        <td class="ringkas">{{ $fmtRata($b['rata']) }}</td>
        <td class="ringkas">{{ $fmtPct($b['persen']) }}</td>
    </tr>
@empty
    <tr><td colspan="{{ 6 + $n + ($pakaiJenis ? 1 : 0) + ($pakaiHarga ? 2 : 0) + ($pakaiNilai ? 3 : 0) }}" class="c">Tidak ada data.</td></tr>
@endforelse
@if(count($baris))
    <tr class="total">
        <td colspan="{{ 3 + ($pakaiJenis ? 1 : 0) + ($pakaiHarga ? 2 : 0) }}" style="text-align:right">Total</td>
        @foreach($kolBulan as $m)<td>{{ $fmt($totalBulan[$m]) }}
            @if($pakaiRpBulan && $totalBulan[$m])
                @if(in_array($nilaiBulan, ['beli', 'keduanya'], true))<span class="rp">{{ number_format($totalRpBeli[$m], 0, ',', '.') }}</span>@endif
                @if(in_array($nilaiBulan, ['jual', 'keduanya'], true))<span class="rp">{{ number_format($totalRpJual[$m], 0, ',', '.') }}</span>@endif
                @if(($totalPctBln[$m] ?? null) !== null)<span class="rp"><b>{{ number_format($totalPctBln[$m], 1, ',', '.') }}%</b></span>@endif
            @endif
        </td>@endforeach
        <td>{{ $fmt(array_sum($totalBulan)) }}</td>@if($pakaiNilai)<td>{{ $fmt($totalNilaiBeli) }}</td><td>{{ $fmt($totalNilaiJual) }}</td><td>{{ $totalMargin !== null ? number_format($totalMargin, 1, ',', '.') . '%' : '-' }}</td>@endif<td>{{ $fmtRata($jumlahRata) }}</td><td>100%</td>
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
