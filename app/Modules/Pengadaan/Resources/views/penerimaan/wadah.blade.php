@extends('layouts.panel')

@section('title', 'Penerimaan Barang')

@section('content')
@include('partials.page-header', [
    'title'    => 'Penerimaan Barang',
    'subtitle' => 'Wadah penerimaan per tahun. Buka satu tahun untuk melihat dan mengimport Excel penerimaan tahun itu (Mitra biMBA Abadi dan BEJ Printing/Majalah).',
    'primary'  => ['url' => route('penerimaan-barang.rekap'), 'label' => 'Rekap Saldo per Bulan', 'icon' => 'pencil'],
])

@include('partials.flash')

@php
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $tgl = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '-';
@endphp

<form method="GET" action="{{ route('penerimaan-barang.index') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-center gap-3">
    <input type="hidden" name="buka" value="1">
    <div class="text-sm font-semibold text-[#162749]">Buka / import tahun lain</div>
    <input type="number" name="tahun" min="2000" max="2100" value="{{ now()->year - 2 }}" required
           class="border border-gray-300 rounded-xl px-3 py-2 text-sm w-28 bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40">
    <button class="bg-[#E85D2A] text-white px-4 py-2 rounded-xl text-sm">Buka wadah</button>
    <span class="text-xs text-gray-500">Mis. 2024. Di halaman tahun itu ada formulir Import Excel; wadah baru muncul di daftar setelah ada datanya.</span>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-gray-500 border-b border-gray-100">
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Wadah</th>
                <th class="px-4 py-3">Periode data</th>
                <th class="px-4 py-3 text-right">Baris MBA</th>
                <th class="px-4 py-3 text-right">Baris Majalah</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($daftar as $i => $d)
                @php
                    $buka = route('penerimaan-barang.index', ['tahun' => $d['tahun']]);
                @endphp
                <tr class="border-b border-gray-50 hover:bg-gray-50/60">
                    <td class="px-4 py-4 text-gray-500">{{ $i + 1 }}</td>
                    <td class="px-4 py-4">
                        <a href="{{ $buka }}" class="font-bold text-[#1B2A4A] hover:text-[#E85D2A]">PENERIMAAN BARANG TAHUN {{ $d['tahun'] }}</a>
                        <div class="text-xs text-gray-400">Januari - Desember {{ $d['tahun'] }}</div>
                    </td>
                    <td class="px-4 py-4 text-gray-600">
                        @if($d['baris'] > 0) {{ $tgl($d['awal']) }} s/d {{ $tgl($d['akhir']) }} @else <span class="text-gray-400">Belum ada data</span> @endif
                    </td>
                    <td class="px-4 py-4 text-right font-semibold">{{ $ang($d['mba']) }}</td>
                    <td class="px-4 py-4 text-right font-semibold">{{ $ang($d['majalah']) }}</td>
                    <td class="px-4 py-4">
                        @if($d['tahun'] === $sekarang)
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700">Berjalan</span>
                        @elseif($d['baris'] > 0)
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Arsip</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-50 text-yellow-700">Kosong</span>
                        @endif
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <a href="{{ $buka }}" class="bg-[#E85D2A] text-white px-3 py-1.5 rounded-xl text-xs font-semibold">Buka</a>
                        <a href="{{ $buka }}#import" class="ml-2 text-xs text-[#E85D2A] underline">Import Excel</a>
                        <a href="{{ route('penerimaan-barang.rekap', ['tahun' => $d['tahun']]) }}" class="ml-2 text-xs text-[#162749] underline">Rekap saldo</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="text-xs text-gray-400 mt-3">
    Tahun muncul otomatis begitu ada data di tahun itu; tahun berjalan dan tahun sebelumnya selalu ada supaya bisa langsung diimport.
    Total seluruh data tersimpan: <b>{{ $ang($total) }}</b> baris. Import di dalam wadah satu tahun hanya menyimpan baris yang tanggalnya di tahun itu.
</p>
@endsection
