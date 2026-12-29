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
    $fmtQ = fn ($v) => $v ? '(qty) ' . number_format($v, 0, ',', '.') : '-';   // jumlah diterima, diberi tanda (qty)
    $fmtRata = fn ($v) => $v ? rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') : '-';
    $fmtPct = fn ($v) => $v ? number_format($v, 2, ',', '.') . '%' : '-';

    // Lebar kolom (%): angka tetap, sisanya untuk teks
    $wHrg = 5.5; $wNilai = 7.5; $wMargin = 5.5;
    $wBulan = $n <= 4 ? 8 : ($n <= 6 ? 6.2 : ($n <= 8 ? 5.2 : 4.6));
    $wNo = 3.5; $wLabel = 7; $wTotal = 11; $wRata = 8;
    $dasar = $wNo + $wLabel + $n * $wBulan + $wTotal + $wRata;
    // Kolom tambahan hanya jika masih muat: Nilai (rentang <= 8 bulan), lalu Harga satuan, lalu Jenis
    $pakaiNilai = $n <= 8;
    $nNilai = $pakaiNilai ? ($tJual ? 1 : 0) : 0;   // jumlah kolom Nilai yang tampil
    $nPersen = ($pakaiNilai && $tPersen) ? 1 : 0;
    $dasar += $nNilai * $wNilai + $nPersen * $wMargin;
    $pakaiRpBulan = $nilaiBulan !== 'tanpa' && $n <= 6; // Rp per bulan hanya untuk rentang pendek
    $pakaiHarga = $pakaiNilai && (100 - $dasar - $wHrg) >= 20;
    $sisa = 100 - $dasar - ($pakaiHarga ? $wHrg : 0);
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
    Rata-rata = total &divide; {{ $jumlahBulan }} bulan (bulan kosong dihitung 0); angka kecil di bawahnya = Rp (rata-rata &times; Harga Beli). Baris CANCEL tidak dihitung.@if(!empty($pdfTanpaKosong)) Produk tanpa penerimaan pada rentang ini tidak dimuat di PDF.@endif @if($pakaiRpBulan) Angka kecil di bawah jumlah = Rp pembelian (jumlah &times; Harga Beli). @elseif($nilaiBulan !== 'tanpa') Rp per bulan tidak dimuat di PDF karena rentang bulan lebar; lihat di Excel. @endif  Total (qty) &amp; Rupiah: Rp di bawah qty = Total Qty &times; Harga Beli (Master Product).
</div>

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
        <th>Total<br>(qty) &amp; Rp</th>@if($pakaiNilai && $tJual)<th>Nilai<br>Penjualan</th>@endif @if($nPersen)<th>% Hrg Beli<br>&amp; Jual</th>@endif<th>Rata-<br>rata</th>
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
        @endif
        @foreach($kolBulan as $m)
            <td class="{{ ($b['bulan'][$m] ?? 0) ? '' : 'kosong' }}">{{ $fmtQ($b['bulan'][$m] ?? 0) }}
                @if($pakaiRpBulan && ($b['bulan'][$m] ?? 0))
                    @if(in_array($nilaiBulan, ['beli', 'keduanya'], true) && ($b['rp_beli'][$m] ?? null) !== null)<span class="rp">{{ number_format($b['rp_beli'][$m], 0, ',', '.') }}</span>@endif
                    @if(in_array($nilaiBulan, ['jual', 'keduanya'], true) && ($b['rp_jual'][$m] ?? null) !== null)<span class="rp">Jual {{ number_format($b['rp_jual'][$m], 0, ',', '.') }}</span>@endif
                    @if($nilaiBulan === 'keduanya' && ($b['pct_bln'][$m] ?? null) !== null)<span class="rp"><b>{{ number_format($b['pct_bln'][$m], 1, ',', '.') }}%</b></span>@endif
                @endif
            </td>
        @endforeach
        <td class="ringkas"><b>{{ $b['total'] ? '(qty) ' . $fmt($b['total']) : '-' }}</b>
            @if($b['total'] && $b['nilai_beli'] !== null)<span class="rp">{{ number_format($b['nilai_beli'], 0, ',', '.') }}</span>@endif
        </td>
        @if($pakaiNilai && $tJual)
            <td class="ringkas">{{ $b['nilai_jual'] !== null && $b['total'] ? number_format($b['nilai_jual'], 0, ',', '.') : '-' }}</td>
        @endif
        @if($nPersen)
            <td class="ringkas">{{ $b['margin'] !== null && $b['total'] ? number_format($b['margin'], 1, ',', '.') . '%' : '-' }}</td>
        @endif
        <td class="ringkas">{{ $b['rata'] ? '(qty) ' . $fmtRata($b['rata']) : '-' }}
            @if($pakaiRpBulan && $b['rata'] && $b['rp_rata'] !== null)<span class="rp">{{ number_format($b['rp_rata'], 0, ',', '.') }}</span>@endif
        </td>
    </tr>
@empty
    <tr><td colspan="{{ 5 + $n + ($pakaiJenis ? 1 : 0) + ($pakaiHarga ? 1 : 0) + $nNilai + $nPersen }}" class="c">Tidak ada data.</td></tr>
@endforelse
@if(count($baris))
    <tr class="total">
        <td colspan="{{ 3 + ($pakaiJenis ? 1 : 0) + ($pakaiHarga ? 1 : 0) }}" style="text-align:right">Total</td>
        @foreach($kolBulan as $m)<td>{{ $fmtQ($totalBulan[$m]) }}
            @if($pakaiRpBulan && $totalBulan[$m])
                @if(in_array($nilaiBulan, ['beli', 'keduanya'], true))<span class="rp">{{ number_format($totalRpBeli[$m], 0, ',', '.') }}</span>@endif
                @if(in_array($nilaiBulan, ['jual', 'keduanya'], true))<span class="rp">Jual {{ number_format($totalRpJual[$m], 0, ',', '.') }}</span>@endif
                @if($nilaiBulan === 'keduanya' && ($totalPctBln[$m] ?? null) !== null)<span class="rp"><b>{{ number_format($totalPctBln[$m], 1, ',', '.') }}%</b></span>@endif
            @endif
        </td>@endforeach
        <td>{{ array_sum($totalBulan) ? '(qty) ' . $fmt(array_sum($totalBulan)) : '-' }}
            @if(array_sum($totalBulan))<span class="rp">{{ number_format($totalNilaiBeli, 0, ',', '.') }}</span>@endif
        </td>@if($pakaiNilai && $tJual)<td>{{ $fmt($totalNilaiJual) }}</td>@endif @if($nPersen)<td>{{ $totalMargin !== null ? number_format($totalMargin, 1, ',', '.') . '%' : '-' }}</td>@endif<td>{{ $jumlahRata ? '(qty) ' . $fmtRata($jumlahRata) : '-' }}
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
