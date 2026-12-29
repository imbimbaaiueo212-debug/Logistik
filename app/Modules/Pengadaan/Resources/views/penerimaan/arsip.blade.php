@extends('layouts.panel')

@section('title', 'Rekap Penerimaan Barang')

@section('content')
@include('partials.page-header', [
    'title'    => $arsip->nama,
    'subtitle' => 'Rekap tersimpan (isi dibekukan): ' . \Carbon\Carbon::parse($arsip->dari_tgl)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($arsip->sampai_tgl)->format('d/m/Y') . ' · dibuat ' . \Carbon\Carbon::parse($arsip->created_at)->format('d/m/Y H:i'),
    'back'      => route('penerimaan-barang.daftar'),
    'backLabel' => 'Daftar Rekap',
])

@include('partials.flash')

@php
    $sumberNama = ['mba' => 'Penerimaan MBA', 'majalah' => 'Penerimaan Majalah'];
@endphp

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-center gap-4 text-sm">
    <span>Baris MBA: <b>{{ number_format($arsip->baris_mba, 0, ',', '.') }}</b></span>
    <span>Baris Majalah: <b>{{ number_format($arsip->baris_majalah, 0, ',', '.') }}</b></span>
    <span>Total jumlah (tanpa yang batal): <b>{{ number_format($arsip->total_jumlah, 0, ',', '.') }}</b></span>
    <form method="POST" action="{{ route('penerimaan-barang.arsip.hapus', $arsip->id) }}" class="ml-auto" onsubmit="return confirm('Hapus rekap ini?')">
        @csrf <button class="px-4 py-2 rounded-xl text-sm border border-red-200 text-red-600">Hapus</button>
    </form>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-auto" style="max-height: 72vh;">
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 text-xs sticky top-0">
            <tr>
                <th class="px-3 py-2 text-left">Tanggal</th>
                <th class="px-3 py-2 text-left">No Faktur</th>
                <th class="px-3 py-2 text-left">Sumber</th>
                <th class="px-3 py-2 text-left">Supplier</th>
                <th class="px-3 py-2 text-left">Label</th>
                <th class="px-3 py-2 text-left">Nama Barang</th>
                <th class="px-3 py-2 text-right">Jumlah</th>
                <th class="px-3 py-2 text-left">Keterangan</th>
            </tr>
        </thead>
        <tbody>
        @forelse($baris as $r)
            <tr class="border-t border-gray-100 {{ ! empty($r['batal']) ? 'bg-red-50 text-gray-400' : '' }}">
                <td class="px-3 py-2 whitespace-nowrap">{{ \Carbon\Carbon::parse($r['tanggal'])->format('d/m/Y') }}</td>
                <td class="px-3 py-2 whitespace-nowrap">{{ $r['no_faktur'] ?: '-' }}</td>
                <td class="px-3 py-2 whitespace-nowrap">{{ $sumberNama[$r['sumber']] ?? $r['sumber'] }}</td>
                <td class="px-3 py-2">{{ $r['supplier'] ?: '-' }}</td>
                <td class="px-3 py-2 whitespace-nowrap font-medium">{{ $r['label'] }}</td>
                <td class="px-3 py-2">{{ $r['nama_barang'] ?: '-' }}</td>
                <td class="px-3 py-2 text-right whitespace-nowrap">{{ number_format($r['jumlah'], 0, ',', '.') }}</td>
                <td class="px-3 py-2 text-xs text-gray-600">{{ $r['keterangan'] ?: '-' }} @if(! empty($r['batal']))<b class="text-red-600">(batal)</b>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-3 py-8 text-center text-gray-400">Rekap kosong.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
