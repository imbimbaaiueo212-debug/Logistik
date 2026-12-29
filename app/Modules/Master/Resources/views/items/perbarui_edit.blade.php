@extends('layouts.panel')

@section('title', 'Edit Usulan Update Item')

@section('content')
@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm w-full bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $lb = 'block text-sm text-gray-600 mb-1';
@endphp
<div class="max-w-2xl bg-white rounded-2xl shadow p-6">
    <h3 class="text-xl font-semibold">Edit Usulan Update Item</h3>
    <p class="text-sm text-gray-500 mb-4">Koreksi isi usulan sebelum di-ACC. Perubahan di sini belum mengubah data item sampai usulan disetujui.</p>

    @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-700 rounded text-sm">{{ $errors->first() }}</div>@endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5 text-sm">
        <div><div class="{{ $lb }}">Label</div><div class="font-semibold">{{ $u->product?->label }}</div></div>
        <div><div class="{{ $lb }}">Nama Produk</div><div>{{ $u->product?->name }}</div></div>
        <div><div class="{{ $lb }}">Supplier</div><div>{{ $u->supplier?->kode_supplier }} - {{ $u->supplier?->nama_supplier }}</div></div>
    </div>

    <form action="{{ route('items.perbarui.ubah', $u->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PATCH')
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="{{ $lb }}">Ukuran</label>
                <input type="text" name="ukuran" maxlength="50" value="{{ old('ukuran', $u->ukuran) }}" class="{{ $inp }}">
                <div class="text-[11px] text-gray-400 mt-1">Sekarang: {{ $item?->ukuran ?: '-' }}</div>
            </div>
            <div>
                <label class="{{ $lb }}">Halaman</label>
                <input type="number" name="hal" min="1" value="{{ old('hal', $u->hal) }}" class="{{ $inp }}">
                <div class="text-[11px] text-gray-400 mt-1">Sekarang: {{ (int) $item?->hal > 0 ? (int) $item->hal : '-' }}</div>
            </div>
            <div>
                <label class="{{ $lb }}">MOQ (Minimum Order Quantity)</label>
                <input type="number" name="moq" min="1" value="{{ old('moq', $u->moq) }}" class="{{ $inp }}">
                <div class="text-[11px] text-gray-400 mt-1">Sekarang: {{ $moqSekarang ? number_format($moqSekarang, 0, ',', '.') : '-' }}</div>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="{{ $lb }}">Tanggal Rilis</label>
                <input type="date" name="tanggal_rilis" value="{{ old('tanggal_rilis', $u->tanggalTampil()?->toDateString()) }}" class="{{ $inp }}">
            </div>
            <div>
                <label class="{{ $lb }}">Bukti (PDF/JPG/PNG, kosongkan bila tidak diganti)</label>
                <input type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png" class="border p-1 rounded text-sm w-full">
                <div class="text-[11px] text-gray-400 mt-1">
                    @if($u->bukti_path)Bukti sekarang: <a href="{{ route('items.perbarui.bukti', $u->id) }}" target="_blank" class="text-blue-600 underline">{{ $u->bukti_nama ?: 'lihat' }}</a>@else Belum ada bukti.@endif
                </div>
            </div>
        </div>
        <div>
            <label class="{{ $lb }}">Catatan (boleh kosong)</label>
            <input type="text" name="catatan" maxlength="190" value="{{ old('catatan', $u->catatan) }}" class="{{ $inp }}">
        </div>
        <div class="flex gap-3 pt-2">
            <button class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-xl text-sm">Simpan</button>
            <a href="{{ route('items.perbarui') }}" class="border border-gray-300 text-gray-700 px-5 py-2 rounded-xl text-sm hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>
@endsection
