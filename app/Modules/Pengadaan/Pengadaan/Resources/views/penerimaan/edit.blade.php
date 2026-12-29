@extends('layouts.panel')

@section('title', 'Edit Penerimaan')

@section('content')
@include('partials.page-header', [
    'title'     => 'Edit Penerimaan',
    'subtitle'  => $r->labelSumber() . ' · setiap perubahan dicatat di riwayat beserta alasannya.',
    'back'      => route('penerimaan-barang.index'),
    'backLabel' => 'Kembali',
])

@include('partials.flash')

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40 w-full';
@endphp

@if($errors->any())
    <div class="mb-3 text-sm bg-red-50 border border-red-200 text-red-700 rounded-xl px-3 py-2">
        @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
@endif

<form method="POST" action="{{ route('penerimaan-barang.update', $r->id) }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4">
    @csrf
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Tanggal <span class="text-red-600">*</span></label>
            <input type="date" name="tanggal" value="{{ old('tanggal', $r->tanggal->format('Y-m-d')) }}" required class="{{ $inp }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">No Faktur</label>
            <input type="text" name="no_faktur" value="{{ old('no_faktur', $r->no_faktur) }}" maxlength="80" class="{{ $inp }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Supplier</label>
            <input type="text" name="supplier" value="{{ old('supplier', $r->supplier) }}" maxlength="150" class="{{ $inp }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Label / SKU <span class="text-red-600">*</span></label>
            <input type="text" name="label" value="{{ old('label', $r->label) }}" maxlength="80" required class="{{ $inp }}">
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-gray-600 mb-1">Nama Barang</label>
            <input type="text" name="nama_barang" value="{{ old('nama_barang', $r->nama_barang) }}" maxlength="255" class="{{ $inp }}" placeholder="{{ $namaMaster ? 'kosong = pakai nama Master: ' . $namaMaster : 'kosong = pakai nama dari Master Product' }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Jumlah <span class="text-red-600">*</span></label>
            <input type="number" name="jumlah" value="{{ old('jumlah', $r->jumlah) }}" step="1" required class="{{ $inp }}">
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-gray-600 mb-1">Keterangan <span class="text-gray-400">(awali dengan CANCEL bila penerimaan dibatalkan: tidak dihitung di rekap)</span></label>
            <input type="text" name="keterangan" value="{{ old('keterangan', $r->keterangan) }}" maxlength="2000" class="{{ $inp }}">
        </div>
    </div>

    <div class="mt-4 bg-orange-50 border border-orange-200 rounded-xl p-3">
        <label class="block text-xs font-semibold text-[#162749] mb-1">Keterangan perubahan <span class="text-red-600">*</span></label>
        <input type="text" name="alasan" value="{{ old('alasan') }}" maxlength="500" required class="{{ $inp }}" placeholder="mis. Jumlah salah ketik, sesuai surat jalan / koreksi tanggal terima">
        <p class="text-[11px] text-gray-500 mt-1">Wajib diisi. Tersimpan di riwayat bersama data yang berubah, nama pengedit, dan waktunya.</p>
    </div>

    <div class="mt-4 flex items-center gap-3">
        <button class="bg-[#E85D2A] text-white px-5 py-2.5 rounded-xl text-sm">Simpan Perubahan</button>
        <a href="{{ route('penerimaan-barang.index') }}" class="text-sm text-gray-500">Batal</a>
    </div>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
    <div class="font-semibold text-[#162749] mb-3">Riwayat perubahan</div>
    @forelse($logs as $lg)
        <div class="border-t border-gray-100 py-2 text-sm first:border-t-0">
            <div class="text-xs text-gray-500">{{ $lg->created_at->format('d/m/Y H:i') }} &middot; {{ $lg->user->name ?? 'User' }}</div>
            <div class="whitespace-pre-line text-gray-800">{{ $lg->perubahan }}</div>
            <div class="text-xs text-amber-700">Keterangan perubahan: {{ $lg->alasan ?: '-' }}</div>
        </div>
    @empty
        <div class="text-sm text-gray-400">Belum pernah diubah.</div>
    @endforelse
</div>
@endsection
