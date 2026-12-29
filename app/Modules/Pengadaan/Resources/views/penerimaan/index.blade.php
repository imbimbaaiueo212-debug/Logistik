@extends('layouts.panel')

@section('title', 'Penerimaan Barang')

@section('content')
@include('partials.page-header', [
    'title'    => 'Penerimaan Barang',
    'subtitle' => 'Penerimaan dari Mitra biMBA Abadi (MBA) dan BEJ Printing (Majalah). Data diimport dari Excel rekap; saldo per bulan ada di Rekap Saldo.',
    'primary'  => ['url' => route('penerimaan-barang.rekap', $tahunWadah ? ['tahun' => $tahunWadah] : []), 'label' => 'Rekap Saldo per Bulan', 'icon' => 'pencil'],
    'secondary' => ['url' => route('penerimaan-barang.daftar'), 'label' => 'Daftar Rekap'],
])

<div class="mb-3 flex flex-wrap items-center gap-2">
    <a href="{{ route('penerimaan-barang.dari-po') }}" class="inline-flex items-center gap-2 bg-[#E85D2A] hover:bg-[#d4511f] text-white px-4 py-2.5 rounded-xl text-sm font-medium transition">+ Penerimaan dari PO</a>
    <a href="{{ route('penerimaan-barang.tambah') }}" class="inline-flex items-center gap-2 border border-[#E85D2A] text-[#E85D2A] hover:bg-orange-50 px-4 py-2.5 rounded-xl text-sm font-medium transition">+ Tambah Penerimaan (tanpa PO)</a>
</div>

@include('partials.flash')

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $bulanNama = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
@endphp

@if($errors->any())
    <div class="mb-3 text-sm bg-red-50 border border-red-200 text-red-700 rounded-xl px-3 py-2">
        @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
@endif

{{-- Import --}}
<form id="import" method="POST" action="{{ route('penerimaan-barang.import') }}" enctype="multipart/form-data" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4">
    @csrf
    @if($tahunWadah)
        <input type="hidden" name="tahun" value="{{ $tahunWadah }}">
    @endif
    <div class="font-semibold text-[#162749] mb-1">Import dari Excel{{ $tahunWadah ? ' - wadah tahun ' . $tahunWadah : '' }}</div>
    @if($tahunWadah)
        <p class="text-xs text-[#E85D2A] mb-2">Hanya baris bertanggal tahun <b>{{ $tahunWadah }}</b> yang disimpan; baris tahun lain dilewati.</p>
    @endif
    <p class="text-xs text-gray-500 mb-3">
        Pilih file Excel rekap. Yang dibaca hanya sheet <b>Penerimaan MBA</b> (boleh per bulan, mis. Penerimaan MBA Jan 26) dan <b>Penerimaan Majalah</b>
        (kolom: No Faktur, Tanggal, Supplier, Label, Jumlah, Nama Barang, Keterangan). Sheet lain diabaikan.
        Import ulang file yang sama aman: baris yang sudah ada dilewati. Keterangan yang diawali CANCEL tidak dihitung di rekap.
    </p>
    <div class="flex flex-wrap items-center gap-3">
        <input type="file" name="file" accept=".xlsx,.xls" required class="{{ $inp }}">
        <button class="bg-[#E85D2A] text-white px-4 py-2 rounded-xl text-sm">Import</button>
        <span class="text-xs text-gray-500">Total data tersimpan: <b>{{ number_format($total, 0, ',', '.') }}</b> baris</span>
    </div>
</form>

{{-- Filter --}}
<form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4">
    @if(request()->filled('tahun')) <input type="hidden" name="tahun" value="{{ request('tahun') }}"> @endif
    @if(request()->filled('bulan')) <input type="hidden" name="bulan" value="{{ request('bulan') }}"> @endif
    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
        <select name="sumber" class="{{ $inp }}">
            <option value="">Semua sumber</option>
            <option value="mba" @selected(request('sumber') === 'mba')>Penerimaan MBA</option>
            <option value="majalah" @selected(request('sumber') === 'majalah')>Penerimaan Majalah</option>
        </select>
        <select name="po" class="{{ $inp }}">
            <option value="">Semua (tautan PO)</option>
            <option value="sudah" @selected(request('po') === 'sudah')>Sudah ditautkan ke PO</option>
            <option value="belum" @selected(request('po') === 'belum')>Belum ditautkan ke PO</option>
        </select>
        <select name="supplier" class="{{ $inp }}">
            <option value="">Semua supplier</option>
            @foreach($supplierList as $sp) <option value="{{ $sp }}" @selected(request('supplier') === $sp)>{{ $sp }}</option> @endforeach
        </select>
        <label class="flex items-center gap-2 text-xs text-gray-500">Dari tanggal
            <input type="date" name="dari_tgl" value="{{ request('dari_tgl') }}" class="{{ $inp }} flex-1">
        </label>
        <label class="flex items-center gap-2 text-xs text-gray-500">Sampai tanggal
            <input type="date" name="sampai_tgl" value="{{ request('sampai_tgl') }}" class="{{ $inp }} flex-1">
        </label>
        <input type="text" name="label" value="{{ request('label') }}" placeholder="Label / SKU, mis. B1A" class="{{ $inp }}">
        <input type="text" name="nama" value="{{ request('nama') }}" placeholder="Nama barang" class="{{ $inp }}">
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="faktur / keterangan" class="{{ $inp }}">
    </div>
    <div class="mt-3 flex items-center gap-3">
        <button class="bg-[#162749] text-white px-5 py-2 rounded-xl text-sm">Terapkan filter</button>
        <a href="{{ route('penerimaan-barang.tahun') }}" class="text-sm text-gray-500">Reset</a>
        <span class="text-xs text-gray-500">{{ number_format($jumlahHasil, 0, ',', '.') }} baris</span>
        <label class="ml-auto flex items-center gap-2 text-sm text-gray-600">Tampilkan
            <select name="per_page" onchange="this.form.submit()" class="{{ $inp }} !w-auto">
                @foreach([50, 100, 200, 300, 500, 1000] as $n) <option value="{{ $n }}" @selected((int) request('per_page', 50) === $n)>{{ $n }}</option> @endforeach
            </select> data per halaman
        </label>
    </div>
</form>

<form method="POST" action="{{ route('penerimaan-barang.simpan') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-center gap-3">
    @csrf
    @foreach(request()->except(['page', 'per_page']) as $k => $v)
        @if(! is_array($v)) <input type="hidden" name="{{ $k }}" value="{{ $v }}"> @endif
    @endforeach
    <div class="text-sm text-gray-600">Rekap yang akan dibuat: <b>{{ number_format($jumlahHasil, 0, ',', '.') }}</b> baris sesuai filter di atas (isinya dibekukan).</div>
    <input type="text" name="nama_rekap" maxlength="190" placeholder="Nama rekap (boleh dikosongkan)" class="{{ $inp }} flex-1 min-w-[220px]">
    <button class="bg-[#E85D2A] text-white px-6 py-2 rounded-xl text-sm font-semibold" onclick="return confirm('Buat rekap dari data yang tampil sekarang? Isinya akan dibekukan.')">Rekap</button>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 text-xs">
            <tr>
                <th class="px-3 py-2 text-left">Tanggal</th>
                <th class="px-3 py-2 text-left">No Faktur</th>
                <th class="px-3 py-2 text-left">Sumber</th>
                <th class="px-3 py-2 text-left">Supplier</th>
                <th class="px-3 py-2 text-left">PO</th>
                <th class="px-3 py-2 text-left">Label</th>
                <th class="px-3 py-2 text-left">Nama Barang</th>
                <th class="px-3 py-2 text-right">Jumlah</th>
                <th class="px-3 py-2 text-left">Keterangan</th>
                <th class="px-3 py-2 text-left">Keterangan perubahan</th>
                <th class="px-3 py-2"></th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $r)
            <tr class="border-t border-gray-100 {{ $r->batal ? 'bg-red-50 text-gray-400' : '' }}">
                <td class="px-3 py-2 whitespace-nowrap">{{ $r->tanggal->format('d/m/Y') }}</td>
                <td class="px-3 py-2 whitespace-nowrap">{{ $r->no_faktur ?: '-' }}
                    @if(! empty($r->no_surat_jalan)) <div class="text-[11px] text-gray-500">SJ: {{ $r->no_surat_jalan }}</div> @endif
                </td>
                <td class="px-3 py-2 whitespace-nowrap">{{ $r->labelSumber() }}</td>
                <td class="px-3 py-2">{{ $r->supplier ?: '-' }}</td>
                <td class="px-3 py-2 whitespace-nowrap">
                    @if(! empty($r->purchase_order_item_id) && isset($poMap[$r->purchase_order_item_id]))
                        <a href="{{ route('po.show', $poMap[$r->purchase_order_item_id]) }}" class="text-blue-700 underline">PO #{{ $poMap[$r->purchase_order_item_id] }}</a>
                        @if(isset($poStatus[$poMap[$r->purchase_order_item_id]]))
                            @php [$pst, $psk] = $poStatus[$poMap[$r->purchase_order_item_id]]; @endphp
                            <div><span class="{{ $psk }} text-white text-[10px] px-1.5 py-0.5 rounded whitespace-nowrap">{{ $pst }}</span></div>
                        @endif
                    @else
                        <span class="text-gray-300">-</span>
                    @endif
                </td>
                <td class="px-3 py-2 whitespace-nowrap font-medium">{{ $r->label }}</td>
                <td class="px-3 py-2">{{ $r->nama_barang ?: ($namaMaster[strtoupper(trim((string) $r->label))] ?? '-') }}</td>
                <td class="px-3 py-2 text-right whitespace-nowrap">{{ number_format($r->jumlah, 0, ',', '.') }}</td>
                <td class="px-3 py-2 text-xs text-gray-600">{{ $r->keterangan ?: '-' }} @if($r->batal)<b class="text-red-600">(batal)</b>@endif</td>
                <td class="px-3 py-2 text-xs min-w-[180px]">
                    @if($r->logs_count > 0)
                        @php $lg = $r->logTerakhir; @endphp
                        <div class="text-amber-700 font-semibold">Diubah {{ $r->logs_count }}x</div>
                        <div class="text-gray-600">{{ $lg->created_at->format('d/m/Y H:i') }} &middot; {{ $lg->user->name ?? 'User' }}</div>
                        <div class="text-gray-500">{{ $lg->alasan ?: '-' }}</div>
                        <a href="{{ route('penerimaan-barang.edit', $r->id) }}" class="text-[#162749] underline">Lihat riwayat</a>
                    @else
                        <span class="text-gray-300">-</span>
                    @endif
                </td>
                <td class="px-3 py-2 text-right whitespace-nowrap">
                    <a href="{{ route('penerimaan-barang.edit', $r->id) }}" class="text-xs text-[#162749] underline mr-2">Edit</a>
                    <form method="POST" action="{{ route('penerimaan-barang.hapus', $r->id) }}" onsubmit="return confirm('Hapus baris ini?')" class="inline">
                        @csrf <button class="text-xs text-red-600 underline">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="11" class="px-3 py-8 text-center text-gray-400">Belum ada data. Import file Excel di atas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
