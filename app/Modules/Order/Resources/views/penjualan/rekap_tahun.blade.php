@extends('layouts.panel')

@section('title', 'Daftar Rekap Penjualan')

@section('content')
@include('partials.page-header', [
    'title'     => 'Daftar Rekap Penjualan',
    'subtitle'  => 'Rekap yang sudah dibuat dari halaman Rekap Penjualan. Angkanya dibekukan saat rekap dibuat.',
    'back'      => route('penjualan.rekap'),
    'backLabel' => 'Buat Rekap',
])

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $tgl = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '-';
@endphp

@if(session('success'))
    <div class="mb-3 px-4 py-2 rounded-xl bg-green-50 text-green-700 text-sm">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-3 px-4 py-2 rounded-xl bg-red-50 text-red-700 text-sm">{{ session('error') }}</div>
@endif
@if(! $tabelAda)
    <div class="mb-3 px-4 py-2 rounded-xl bg-yellow-50 text-yellow-800 text-sm">Tabel rekap belum ada. Jalankan <code>php artisan migrate</code>.</div>
@endif

<form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4">
    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Tahun</label>
            <select name="tahun" class="{{ $inp }} min-w-[200px]">
                <option value="0">Semua tahun</option>
                @foreach($semuaTahun as $t)
                    <option value="{{ $t }}" @selected($filterTahun === (int) $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <button class="bg-[#1B2A4A] text-white px-5 py-2 rounded-xl text-sm font-semibold">Terapkan filter</button>
        <a href="{{ route('penjualan.rekap.tahun') }}" class="text-sm text-gray-500 py-2">Reset</a>
        <a href="{{ route('penjualan.rekap') }}" class="ml-auto bg-[#E85D2A] text-white px-4 py-2 rounded-xl text-sm font-semibold">+ Buat rekap baru</a>
    </div>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-gray-500 border-b border-gray-100">
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Rekap</th>
                <th class="px-4 py-3">Periode</th>
                <th class="px-4 py-3 text-right">Produk</th>
                <th class="px-4 py-3 text-right">Total Qty</th>
                <th class="px-4 py-3 text-right">Total Rp</th>
                <th class="px-4 py-3">Dibuat</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($daftar as $i => $d)
                <tr class="border-b border-gray-50 hover:bg-gray-50/60">
                    <td class="px-4 py-4 text-gray-500">{{ $i + 1 }}</td>
                    <td class="px-4 py-4">
                        <a href="{{ route('penjualan.rekap.arsip', $d->id) }}" class="font-bold text-[#1B2A4A] hover:text-[#E85D2A]">{{ $d->nama }}</a>
                        <div class="text-xs text-gray-400">{{ $d->periode_label }}</div>
                    </td>
                    <td class="px-4 py-4 text-gray-600 whitespace-nowrap">{{ $tgl($d->dari_tgl) }} s/d {{ $tgl($d->sampai_tgl) }}</td>
                    <td class="px-4 py-4 text-right">{{ $ang($d->jumlah_produk) }}</td>
                    <td class="px-4 py-4 text-right font-semibold">{{ $ang($d->total_qty) }}</td>
                    <td class="px-4 py-4 text-right">Rp {{ $ang($d->total_rp) }}</td>
                    <td class="px-4 py-4 text-gray-500 whitespace-nowrap">{{ \Carbon\Carbon::parse($d->created_at)->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <a href="{{ route('penjualan.rekap.arsip', $d->id) }}" class="bg-[#E85D2A] text-white px-3 py-1.5 rounded-xl text-xs font-semibold">Buka rekap</a>
                        <form method="POST" action="{{ route('penjualan.rekap.arsip.hapus', $d->id) }}" class="inline" onsubmit="return confirm('Hapus rekap ini?')">
                            @csrf @method('DELETE')
                            <button class="ml-2 text-xs text-red-600 underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">Belum ada rekap. Klik "+ Buat rekap baru", atur filter, lalu klik Rekap.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
