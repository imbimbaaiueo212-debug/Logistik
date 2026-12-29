@extends('layouts.panel')

@section('title', 'Penerimaan Barang')

@section('content')
@include('partials.page-header', [
    'title'    => 'Penerimaan Barang',
    'subtitle' => 'Penerimaan dari Mitra biMBA Abadi (MBA) dan BEJ Printing (Majalah). Data diimport dari Excel rekap; saldo per bulan ada di Rekap Saldo.',
    'primary'  => ['url' => route('penerimaan-barang.rekap'), 'label' => 'Rekap Saldo per Bulan', 'icon' => 'pencil'],
])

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
<form method="POST" action="{{ route('penerimaan-barang.import') }}" enctype="multipart/form-data" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4">
    @csrf
    <div class="font-semibold text-[#162749] mb-1">Import dari Excel</div>
    <p class="text-xs text-gray-500 mb-3">
        Pilih file Excel rekap. Yang dibaca hanya sheet <b>Penerimaan MBA</b> dan <b>Penerimaan Majalah</b>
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
    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
        <select name="sumber" class="{{ $inp }}">
            <option value="">Semua sumber</option>
            <option value="mba" @selected(request('sumber') === 'mba')>Penerimaan MBA</option>
            <option value="majalah" @selected(request('sumber') === 'majalah')>Penerimaan Majalah</option>
        </select>
        <select name="supplier" class="{{ $inp }}">
            <option value="">Semua supplier</option>
            @foreach($supplierList as $sp) <option value="{{ $sp }}" @selected(request('supplier') === $sp)>{{ $sp }}</option> @endforeach
        </select>
        <select name="tahun" class="{{ $inp }}">
            <option value="">Semua tahun</option>
            @foreach($tahunList as $t) <option value="{{ $t }}" @selected((string) request('tahun') === (string) $t)>{{ $t }}</option> @endforeach
        </select>
        <select name="bulan" class="{{ $inp }}">
            <option value="">Semua bulan</option>
            @foreach($bulanNama as $n => $nm) <option value="{{ $n }}" @selected((string) request('bulan') === (string) $n)>{{ $nm }}</option> @endforeach
        </select>
        <input type="text" name="label" value="{{ request('label') }}" placeholder="Label / SKU, mis. B1A" class="{{ $inp }}">
        <input type="text" name="nama" value="{{ request('nama') }}" placeholder="Nama barang" class="{{ $inp }}">
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="faktur / keterangan" class="{{ $inp }}">
    </div>
    <div class="mt-3 flex items-center gap-3">
        <button class="bg-[#162749] text-white px-5 py-2 rounded-xl text-sm">Terapkan filter</button>
        <a href="{{ route('penerimaan-barang.index') }}" class="text-sm text-gray-500">Reset</a>
    </div>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 text-xs">
            <tr>
                <th class="px-3 py-2 text-left">Tanggal</th>
                <th class="px-3 py-2 text-left">No Faktur</th>
                <th class="px-3 py-2 text-left">Sumber</th>
                <th class="px-3 py-2 text-left">Supplier</th>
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
                <td class="px-3 py-2 whitespace-nowrap">{{ $r->no_faktur ?: '-' }}</td>
                <td class="px-3 py-2 whitespace-nowrap">{{ $r->labelSumber() }}</td>
                <td class="px-3 py-2">{{ $r->supplier ?: '-' }}</td>
                <td class="px-3 py-2 whitespace-nowrap font-medium">{{ $r->label }}</td>
                <td class="px-3 py-2">{{ $r->nama_barang ?: ($namaMaster[$r->label] ?? '-') }}</td>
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
            <tr><td colspan="10" class="px-3 py-8 text-center text-gray-400">Belum ada data. Import file Excel di atas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
