@extends('layouts.panel')

@section('title', 'Edit Produk - Penyesuaian Jual')

@section('content')
@php
    $in = 'w-full border border-gray-200 bg-gray-50 text-gray-600 rounded-lg px-4 py-2.5';
    $lb = 'block text-sm font-medium mb-1';
    $rp = fn ($v) => $v === null || $v === '' ? '' : 'Rp ' . number_format((float) $v, 0, ',', '.');
    $nama = fn ($v) => ucfirst(str_replace('_', ' ', (string) $v));
    $roleSekarang = old('role', $p->role);
    $opsi = collect($opsiRole)->when($roleSekarang, fn ($c) => $c->push($roleSekarang))->unique()->values();
@endphp
<div class="bg-white rounded-2xl shadow p-8 max-w-4xl mx-auto">
    <h2 class="text-2xl font-semibold mb-1">Edit Produk</h2>
    <p class="text-sm text-gray-500 mb-6">Data produk hanya dibaca. Yang bisa diubah di sini hanya <b>Role</b>; hasilnya tampil di Rekap.</p>

    @if($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <form method="POST" action="{{ route('penyesuaian-harga-jual.role', [$batch->id, $baris->id]) }}">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div><label class="{{ $lb }}">Jenis</label><input type="text" value="{{ $p->jenis }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">Kategori</label><input type="text" value="{{ $p->kategori }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">Sub Kategori</label><input type="text" value="{{ $p->sub_kategori }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">Label</label><input type="text" value="{{ $p->label }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">SKU</label><input type="text" value="{{ $p->sku }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">Nama Produk</label><input type="text" value="{{ $p->name }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">Satuan</label><input type="text" value="{{ $p->satuan }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">Isi</label><input type="text" value="{{ $p->isi }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">Harga Beli</label><input type="text" value="{{ $rp($p->harga_beli) }}" class="{{ $in }}" disabled></div>
            <div><label class="{{ $lb }}">Harga Jual</label><input type="text" value="{{ $rp($p->harga_jual) }}" class="{{ $in }}" disabled></div>
            <div class="md:col-span-2">
                <label class="{{ $lb }}">Role</label>
                <select name="role" class="w-full border border-gray-300 rounded-lg px-4 py-2.5">
                    <option value="">- Belum diisi -</option>
                    @foreach($opsi as $v)
                        <option value="{{ $v }}" @selected($roleSekarang === $v)>{{ $nama($v) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex gap-3 mt-8">
            <button class="flex-1 bg-blue-500 text-white font-medium rounded-lg py-2.5">Simpan</button>
            <a href="{{ route('penyesuaian-harga-jual.show', $batch->id) }}" class="flex-1 text-center bg-gray-300 text-gray-700 font-medium rounded-lg py-2.5">Batal</a>
        </div>
    </form>
</div>
@endsection
