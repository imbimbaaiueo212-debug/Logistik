@extends('layouts.panel')

@section('title', 'Penyesuaian Excel untuk Rekap Penjualan')

@section('content')
@include('partials.page-header', [
    'title'     => 'Penyesuaian Excel (Staterkit dan lainnya)',
    'subtitle'  => 'Staterkit dan penjualan yang hanya tercatat di Excel. Ikut dijumlahkan ke Rekap Penjualan hanya pada Status "Seperti Excel stok".',
    'back'      => route('penjualan.rekap'),
    'backLabel' => 'Rekap Penjualan',
])

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $nmBulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
@endphp

@if(session('error'))
    <div class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">{{ $errors->first() }}</div>
@endif
@if(session('ok'))
    <div class="mb-4 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm px-4 py-3">{{ session('ok') }}</div>
@endif
@unless($ada)
    <div class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">Tabel belum ada. Jalankan <code>php artisan migrate</code> dulu.</div>
@endunless

<form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap gap-3 items-center">
    <input type="number" name="tahun" value="{{ $tahun }}" class="{{ $inp }} w-28">
    <select name="bulan" class="{{ $inp }}">
        @for($m = 1; $m <= 12; $m++) <option value="{{ $m }}" @selected($bulan === $m)>{{ $nmBulan[$m] }}</option> @endfor
    </select>
    <button class="px-4 py-2 rounded-xl bg-[#0f1b3d] text-white text-sm">Tampilkan</button>
</form>

<form method="POST" action="{{ route('penjualan.rekap.staterkit.impor') }}" enctype="multipart/form-data" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4">
    @csrf
    <input type="hidden" name="tahun" value="{{ $tahun }}">
    <input type="hidden" name="bulan" value="{{ $bulan }}">
    <div class="text-sm font-semibold mb-1">Impor dari Excel ({{ $nmBulan[$bulan] }} {{ $tahun }})</div>
    <div class="text-xs text-gray-500 mb-2">Pilih file Excel stok yang memuat sheet "Global Stok ...". Yang diambil: kolom Staterkit, dan produk yang sama sekali tidak ada di rekap program (penjualan di luar aplikasi). Produk yang sudah ada di program tidak ditambah, supaya selisih yang perlu diperbaiki tidak tertutup. <b>Semua isian bulan ini diganti.</b></div>
    <div class="flex flex-wrap gap-3 items-center">
        <input type="file" name="berkas" accept=".xlsx,.xlsm" required class="text-sm">
        <label class="text-sm flex items-center gap-2"><input type="checkbox" name="luar_aplikasi" value="1" checked> Sertakan produk di luar aplikasi</label>
        <button class="px-4 py-2 rounded-xl bg-[#0f1b3d] text-white text-sm">Impor</button>
    </div>
</form>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <form method="POST" action="{{ route('penjualan.rekap.staterkit.simpan') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <div class="text-sm font-semibold mb-1">Isi {{ $nmBulan[$bulan] }} {{ $tahun }}</div>
        <div class="text-xs text-gray-500 mb-2">Satu baris satu produk: label lalu jumlah, misalnya <code>B1A 25</code>. Label yang sudah ada akan diganti angkanya.</div>
        <textarea name="isi" rows="8" class="{{ $inp }} w-full font-mono" placeholder="B1A 25"></textarea>
        <button class="mt-3 px-4 py-2 rounded-xl bg-[#E85D2A] text-white text-sm">Simpan</button>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="text-sm font-semibold mb-2">Tersimpan {{ $nmBulan[$bulan] }} {{ $tahun }}</div>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-gray-500"><th class="py-1">Label</th><th class="py-1">Keterangan</th><th class="py-1 text-right">Qty</th><th></th></tr></thead>
            <tbody>
            @forelse($data as $d)
                <tr class="border-t">
                    <td class="py-1">{{ $d->label }}</td>
                    <td class="py-1 text-gray-500 text-xs">{{ $d->keterangan ?? "Staterkit" }}</td>
                    <td class="py-1 text-right">{{ number_format($d->qty, 0, ',', '.') }}</td>
                    <td class="py-1 text-right">
                        <form method="POST" action="{{ route('penjualan.rekap.staterkit.hapus', $d->id) }}" onsubmit="return confirm('Hapus baris ini?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 text-xs">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-3 text-gray-400">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
