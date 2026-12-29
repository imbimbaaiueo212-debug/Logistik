@extends('layouts.panel')

@section('title', 'Rekap Saldo Penerimaan')

@section('content')
@include('partials.page-header', [
    'title'     => 'Rekap Saldo Penerimaan ' . (($dari === 1 && $sampai === 12) ? '' : (($dari === $sampai ? ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$dari] : ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$dari] . ' - ' . ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$sampai]) . ' ')) . $tahun,
    'subtitle'  => 'Jumlah penerimaan per produk untuk setiap bulan (Januari sampai Desember). Baris CANCEL dan penerimaan tanpa No Faktur tidak dihitung. Rata-rata = total dibagi jumlah bulan yang dipilih, dengan Rp di bawahnya (rata-rata × Harga Beli).',
    'back'      => route('penerimaan-barang.index'),
    'backLabel' => 'Penerimaan',
])

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $fmt = fn ($v) => $v ? number_format($v, 0, ',', '.') : '-';
    $fmtQ = fn ($v) => $v ? '<span class="text-green-700 font-semibold">' . number_format($v, 0, ',', '.') . '</span>' : '-';   // jumlah diterima (qty) = hijau
    $fmtRata = fn ($v) => $v ? rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') : '-';
    $fmtPct = fn ($v) => $v ? number_format($v, 2, ',', '.') . '%' : '-';
    $namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $kolBulan = range($dari, $sampai);   // hanya kolom bulan dalam rentang
    $penuh = ($dari === 1 && $sampai === 12);
    $namaRentang = $dari === $sampai ? $namaBulan[$dari] : $namaBulan[$dari] . ' - ' . $namaBulan[$sampai];
    $labelTotal = ($penuh ? '' : $namaRentang . ' ') . $tahun;
@endphp

<form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4">
    <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
        <select name="tahun" class="{{ $inp }}">
            @foreach($tahunList as $t) <option value="{{ $t }}" @selected($tahun === $t)>Tahun {{ $t }}</option> @endforeach
        </select>
        <select name="dari" class="{{ $inp }}" title="Dari bulan">
            @foreach($namaBulan as $n => $nm) <option value="{{ $n }}" @selected($dari === $n)>Dari {{ $nm }}</option> @endforeach
        </select>
        <select name="sampai" class="{{ $inp }}" title="Sampai bulan">
            @foreach($namaBulan as $n => $nm) <option value="{{ $n }}" @selected($sampai === $n)>Sampai {{ $nm }}</option> @endforeach
        </select>
        <select name="sumber" class="{{ $inp }}">
            <option value="">Semua (MBA + Majalah)</option>
            <option value="mba" @selected($sumber === 'mba')>Penerimaan MBA saja</option>
            <option value="majalah" @selected($sumber === 'majalah')>Penerimaan Majalah saja</option>
        </select>
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="cari label / nama / jenis" class="{{ $inp }}">
        <select name="supplier" class="{{ $inp }}">
            <option value="">Semua supplier</option>
            @foreach($supplierList as $sp) <option value="{{ $sp }}" @selected($fSupplier === $sp)>{{ $sp }}</option> @endforeach
        </select>
        <select name="kelompok" class="{{ $inp }}" title="Rekap hanya memuat produk reguler: Modul, Seragam Anak, dan Majalah">
            <option value="">Semua (Modul, Seragam Anak, Majalah)</option>
            <option value="modul" @selected(($fKelompok ?? null) === 'modul')>Modul</option>
            <option value="seragam" @selected(($fKelompok ?? null) === 'seragam')>Seragam Anak</option>
            <option value="majalah" @selected(($fKelompok ?? null) === 'majalah')>Majalah</option>
        </select>
        <select name="kategori" class="{{ $inp }}">
            <option value="">Semua kategori</option>
            @foreach($kategoriList as $k) <option value="{{ $k }}" @selected($fKategori === $k)>{{ $k }}</option> @endforeach
        </select>
        <select name="jenis" class="{{ $inp }}">
            <option value="">Semua jenis</option>
            @foreach($jenisList as $j) <option value="{{ $j }}" @selected($fJenis === $j)>{{ $j }}</option> @endforeach
        </select>
        <input type="text" name="label" value="{{ request('label') }}" placeholder="SKU / Label, mis. B1A" class="{{ $inp }}">
        <select name="edisi_dari" class="{{ $inp }}" title="Khusus majalah: dari edisi">
            <option value="">Majalah: dari edisi</option>
            @foreach($edisiList as $no => $nm) <option value="{{ $no }}" @selected($fEdisiDari === $no)>Edisi {{ $no }}</option> @endforeach
        </select>
        <select name="edisi_sampai" class="{{ $inp }}" title="Khusus majalah: sampai edisi">
            <option value="">Majalah: sampai edisi</option>
            @foreach($edisiList as $no => $nm) <option value="{{ $no }}" @selected($fEdisiSampai === $no)>Edisi {{ $no }}</option> @endforeach
        </select>
        <select name="bulan_majalah" class="{{ $inp }}" title="Bulan majalah dihitung menurut">
            <option value="" @selected(! in_array(request('bulan_majalah'), ['terima', 'edisi'], true))>Majalah: semua (tanpa keterangan di PDF)</option>
            <option value="terima" @selected(request('bulan_majalah') === 'terima')>Majalah: bulan menurut tanggal terima</option>
            <option value="edisi" @selected(request('bulan_majalah') === 'edisi')>Majalah: bulan menurut edisi</option>
        </select>
        <select name="nilai_bulan" class="{{ $inp }}" title="Nilai rupiah di bawah jumlah tiap bulan">
            <option value="beli" @selected($nilaiBulan === 'beli')>Rp per bulan: Pembelian</option>
            <option value="tanpa" @selected($nilaiBulan === 'tanpa')>Rp per bulan: tidak ditampilkan</option>
        </select>
        <label class="flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" name="kosong" value="1" @checked(request()->boolean('kosong'))> Sembunyikan produk yang tidak ada penerimaan
        </label>
    </div>
    <div class="mt-3 flex items-center gap-3">
        <button class="bg-[#162749] text-white px-5 py-2 rounded-xl text-sm">Terapkan</button>
        <a href="{{ route('penerimaan-barang.rekap') }}" class="text-sm text-gray-500">Reset</a>
        <span class="text-xs text-gray-500">{{ count($baris) }} produk</span>
        <span class="ml-auto flex items-center gap-2">
            <a href="{{ route('penerimaan-barang.rekap.pdf', request()->query()) }}" target="_blank" class="bg-[#E85D2A] text-white px-4 py-2 rounded-xl text-sm">Unduh PDF</a>
            <a href="{{ route('penerimaan-barang.rekap.pdf-majalah', request()->except('kelompok')) }}" target="_blank" class="bg-purple-600 text-white px-4 py-2 rounded-xl text-sm" title="PDF khusus Majalah: bulan ke bawah, edisi ke kanan">Unduh PDF Majalah</a>
            <a href="{{ route('penerimaan-barang.rekap.excel', request()->query()) }}" class="bg-green-600 text-white px-4 py-2 rounded-xl text-sm">Unduh Excel</a>
        </span>
        @if($labelKembar > 0)
            <span class="text-xs text-amber-700">{{ $labelKembar }} produk Master memakai Label yang sama dengan produk lain (angka sama seperti di Excel; total bawah menghitung tiap Label sekali).</span>
        @endif
    </div>
</form>

<div class="bg-white rounded-xl border border-gray-100 px-4 py-2 mb-2 text-[11px] text-gray-600 leading-relaxed">
    <b>Cara membaca angka:</b><br>
    <span class="text-green-700"><b>angka hijau</b> = jumlah diterima (qty).</span><br>
    <span class="text-blue-700"><b>Rp</b> (biru, kecil di bawah qty) = qty &times; Harga Beli (pembelian).</span><br>
    Semua nilai Rp di tabel ini diambil dari <b>Harga Beli</b> Master Product.<br>
    Kolom <b>Total</b> = total qty (hijau), dengan Rp di bawahnya = Total Qty &times; Harga Beli.<br>
    Baris <b>Total</b> di bawah dihitung dari semua produk yang tampil.<br>
    <b class="text-orange-600">Hanya penerimaan ber-No Faktur yang dihitung.</b>
    Tidak dihitung (tanpa No Faktur): {{ number_format($tanpaFakturN ?? 0, 0, ',', '.') }} baris, {{ number_format($tanpaFakturQty ?? 0, 0, ',', '.') }} qty.
</div>
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-auto" style="max-height: 72vh;">
    <table class="min-w-full text-xs">
        <thead class="bg-gray-50 text-gray-600 sticky top-0 z-10">
            <tr>
                <th class="px-2 py-2 text-left">No</th>
                <th class="px-2 py-2 text-left">Kategori</th>
                <th class="px-2 py-2 text-left">Jenis</th>
                <th class="px-2 py-2 text-left">Label</th>
                <th class="px-2 py-2 text-left">Nama Produk</th>
                <th class="px-2 py-2 text-right">Harga Beli</th>
                @foreach($kolBulan as $m) <th class="px-2 py-2 text-right">{{ $dari === $sampai ? $namaBulan[$m] : $bln[$m - 1] }}</th> @endforeach
                <th class="px-2 py-2 text-right bg-gray-100">Total<br>Qty &amp; Rupiah</th>
                @if($tJual)
                <th class="px-2 py-2 text-right bg-gray-100">Nilai Penjualan<br><span class="font-normal">(Total &times; Harga Jual)</span></th>
                @endif
                @if($tPersen)
                <th class="px-2 py-2 text-right bg-gray-100">Presentasi<br>HRG Beli &amp; Jual</th>
                @endif
                <th class="px-2 py-2 text-right bg-gray-100">Rata-rata</th>
            </tr>
        </thead>
        <tbody>
        @forelse($baris as $i => $b)
            <tr class="border-t border-gray-100">
                <td class="px-2 py-1.5">{{ $i + 1 }}</td>
                <td class="px-2 py-1.5">{{ $b['kategori'] }}</td>
                <td class="px-2 py-1.5">{{ $b['jenis'] }}</td>
                <td class="px-2 py-1.5 whitespace-nowrap font-medium">{{ $b['label'] }}</td>
                <td class="px-2 py-1.5">{{ $b['nama'] }}</td>
                <td class="px-2 py-1.5 text-right whitespace-nowrap">{{ $b['beli'] !== null ? 'Rp ' . number_format($b['beli'], 0, ',', '.') : '-' }}</td>
                @foreach($kolBulan as $m)
                    <td class="px-2 py-1.5 text-right whitespace-nowrap {{ ($b['bulan'][$m] ?? 0) ? '' : 'text-gray-300' }}">
                        {!! $fmtQ($b['bulan'][$m] ?? 0) !!}
                        @if(($b['bulan'][$m] ?? 0) && $nilaiBulan !== 'tanpa')
                            @if(in_array($nilaiBulan, ['beli', 'keduanya'], true) && ($b['rp_beli'][$m] ?? null) !== null)
                                <div class="text-[10px] font-normal text-blue-700" title="Pembelian = jumlah × Harga Beli">Rp {{ number_format($b['rp_beli'][$m], 0, ',', '.') }}</div>
                            @endif
                            @if(in_array($nilaiBulan, ['jual', 'keduanya'], true) && ($b['rp_jual'][$m] ?? null) !== null)
                                <div class="text-[10px] font-normal text-green-700" title="Penjualan = jumlah × Harga Jual satuan">Jual: Rp {{ number_format($b['rp_jual'][$m], 0, ',', '.') }}</div>
                            @endif
                            @if($nilaiBulan === 'keduanya' && ($b['pct_bln'][$m] ?? null) !== null)
                                <div class="text-[10px] font-semibold text-orange-600" title="Selisih harga jual terhadap harga beli">Selisih {{ ($b['pct_bln'][$m]) > 0 ? '+' : '' }}{{ number_format($b['pct_bln'][$m], 2, ',', '.') }}%</div>
                            @endif
                        @endif
                    </td>
                @endforeach
                <td class="px-2 py-1.5 text-right whitespace-nowrap font-semibold bg-gray-50">{!! $fmtQ($b['total']) !!}
                    @if($b['total'] && $b['nilai_beli'] !== null)
                        <div class="text-[10px] font-normal text-blue-700" title="Total Qty × Harga Beli">Rp {{ number_format($b['nilai_beli'], 0, ',', '.') }}</div>
                    @endif
                </td>
                @if($tJual)
                <td class="px-2 py-1.5 text-right whitespace-nowrap bg-gray-50">{{ $b['nilai_jual'] !== null && $b['total'] ? 'Rp ' . number_format($b['nilai_jual'], 0, ',', '.') : '-' }}</td>
                @endif
                @if($tPersen)
                <td class="px-2 py-1.5 text-right whitespace-nowrap bg-gray-50">{{ $b['margin'] !== null ? number_format($b['margin'], 2, ',', '.') . '%' : '-' }}</td>
                @endif
                <td class="px-2 py-1.5 text-right whitespace-nowrap bg-gray-50">{!! $b['rata'] ? '<span class="text-green-700 font-semibold">' . $fmtRata($b['rata']) . '</span>' : '-' !!}
                    @if($b['rata'] && $nilaiBulan !== 'tanpa' && $b['rp_rata'] !== null)
                        <div class="text-[10px] font-normal text-blue-700" title="Rata-rata qty × Harga Beli">Rp {{ number_format($b['rp_rata'], 0, ',', '.') }}</div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ 8 + count($kolBulan) }}" class="px-3 py-8 text-center text-gray-400">Belum ada penerimaan untuk {{ $penuh ? 'tahun' : strtolower($namaRentang) }} {{ $tahun }}.</td></tr>
        @endforelse
        </tbody>
        @if(count($baris))
        <tfoot class="bg-gray-50 font-semibold sticky bottom-0">
            <tr class="border-t border-gray-300">
                <td colspan="6" class="px-2 py-2 text-right">Total</td>
                @foreach($kolBulan as $m)
                    <td class="px-2 py-2 text-right whitespace-nowrap">
                        {!! $fmtQ($totalBulan[$m]) !!}
                        @if($totalBulan[$m] && $nilaiBulan !== 'tanpa')
                            @if(in_array($nilaiBulan, ['beli', 'keduanya'], true))<div class="text-[10px] font-normal text-blue-700" title="Pembelian = jumlah × Harga Beli">Rp {{ number_format($totalRpBeli[$m], 0, ',', '.') }}</div>@endif
                            @if(in_array($nilaiBulan, ['jual', 'keduanya'], true))<div class="text-[10px] font-normal text-green-700" title="Penjualan = jumlah × Harga Jual satuan">Jual: Rp {{ number_format($totalRpJual[$m], 0, ',', '.') }}</div>@endif
                            @if($nilaiBulan === 'keduanya' && ($totalPctBln[$m] ?? null) !== null)<div class="text-[10px] font-semibold text-orange-600" title="Selisih harga jual terhadap harga beli">Selisih {{ ($totalPctBln[$m]) > 0 ? '+' : '' }}{{ number_format($totalPctBln[$m], 2, ',', '.') }}%</div>@endif
                        @endif
                    </td>
                @endforeach
                <td class="px-2 py-2 text-right whitespace-nowrap bg-gray-100 font-semibold">{!! $fmtQ(array_sum($totalBulan)) !!}
                    @if(array_sum($totalBulan))
                        <div class="text-[10px] font-normal text-blue-700" title="Total Qty × Harga Beli">Rp {{ number_format($totalNilaiBeli, 0, ',', '.') }}</div>
                    @endif
                </td>
                @if($tJual)
                <td class="px-2 py-2 text-right whitespace-nowrap bg-gray-100">{{ $totalNilaiJual ? 'Rp ' . number_format($totalNilaiJual, 0, ',', '.') : '-' }}</td>
                @endif
                @if($tPersen)
                <td class="px-2 py-2 text-right whitespace-nowrap bg-gray-100">{{ $totalMargin !== null ? number_format($totalMargin, 2, ',', '.') . '%' : '-' }}</td>
                @endif
                <td class="px-2 py-2 text-right whitespace-nowrap bg-gray-100">{!! $jumlahRata ? '<span class="text-green-700 font-semibold">' . $fmtRata($jumlahRata) . '</span>' : '-' !!}
                    @if($jumlahRata && $nilaiBulan !== 'tanpa')
                        <div class="text-[10px] font-normal text-blue-700" title="Rata-rata qty × Harga Beli">Rp {{ number_format($totalRpRata, 0, ',', '.') }}</div>
                    @endif
                </td>
            </tr>
        </tfoot>
        @endif
    </table>
</div>
@if($nilaiBulan !== 'tanpa')
    <div class="text-[11px] text-gray-500 mt-2">Angka kecil di bawah jumlah tiap bulan = nilai Rp:
        @if(in_array($nilaiBulan, ['beli', 'keduanya'], true)) <span class="text-blue-700">biru = jumlah &times; Harga Beli (pembelian)</span> @endif
        @if(in_array($nilaiBulan, ['jual', 'keduanya'], true)) <span class="text-green-700">hijau = jumlah &times; Harga Jual satuan (penjualan)</span> @endif
        @if($nilaiBulan === 'keduanya') <span class="text-orange-600">oranye % = Presentasi HRG Beli &amp; Jual bulan itu (Penjualan &minus; Pembelian) &divide; Pembelian</span> @endif
    </div>
@endif
@endsection
