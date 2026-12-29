@extends('layouts.panel')

@section('title', 'Daftar Rekap Penerimaan Barang')

@section('content')
@include('partials.page-header', [
    'title'    => 'Daftar Rekap Penerimaan Barang',
    'subtitle' => 'Rekap yang sudah dibuat dari halaman Penerimaan. Isinya dibekukan saat rekap dibuat (Mitra biMBA Abadi dan BEJ Printing/Majalah).',
    'primary'  => ['url' => route('penerimaan-barang.rekap'), 'label' => 'Rekap Saldo per Bulan', 'icon' => 'pencil'],
    'back'      => route('penerimaan-barang.tahun'),
    'backLabel' => 'Buat Rekap',
])

@include('partials.flash')

@php
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $tgl = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '-';
@endphp

@if(! $tabelAda)
    <div class="mb-3 px-4 py-2 rounded-xl bg-yellow-50 text-yellow-800 text-sm">Tabel rekap belum ada. Jalankan <code>php artisan migrate</code>.</div>
@endif

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-gray-500 border-b border-gray-100">
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Rekap</th>
                <th class="px-4 py-3">Periode data</th>
                <th class="px-4 py-3 text-right">Baris MBA</th>
                <th class="px-4 py-3 text-right">Baris Majalah</th>
                <th class="px-4 py-3">Dibuat</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($daftar as $i => $d)
                <tr class="border-b border-gray-50 hover:bg-gray-50/60">
                    <td class="px-4 py-4 text-gray-500">{{ $i + 1 }}</td>
                    <td class="px-4 py-4">
                        <a href="{{ route('penerimaan-barang.arsip', $d->id) }}" class="font-bold text-[#1B2A4A] hover:text-[#E85D2A]">{{ $d->nama }}</a>
                        <div class="text-xs text-gray-400">Total jumlah: {{ $ang($d->total_jumlah) }}</div>
                    </td>
                    <td class="px-4 py-4 text-gray-600 whitespace-nowrap">{{ $tgl($d->dari_tgl) }} s/d {{ $tgl($d->sampai_tgl) }}</td>
                    <td class="px-4 py-4 text-right font-semibold">{{ $ang($d->baris_mba) }}</td>
                    <td class="px-4 py-4 text-right font-semibold">{{ $ang($d->baris_majalah) }}</td>
                    <td class="px-4 py-4 text-gray-500 whitespace-nowrap">{{ \Carbon\Carbon::parse($d->created_at)->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <a href="{{ route('penerimaan-barang.arsip', $d->id) }}" class="bg-[#E85D2A] text-white px-3 py-1.5 rounded-xl text-xs font-semibold">Buka</a>
                        <a href="{{ route('penerimaan-barang.rekap', ['tahun' => $d->tahun]) }}" class="ml-2 text-xs text-[#162749] underline">Rekap saldo</a>
                        <form method="POST" action="{{ route('penerimaan-barang.arsip.hapus', $d->id) }}" class="inline" onsubmit="return confirm('Hapus rekap ini?')">
                            @csrf <button class="ml-2 text-xs text-red-600 underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">Belum ada rekap. Buka Penerimaan, atur filter tanggal, lalu klik Rekap.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="text-xs text-gray-400 mt-3">Total seluruh data penerimaan tersimpan: <b>{{ $ang($total) }}</b> baris.</p>
@endsection
