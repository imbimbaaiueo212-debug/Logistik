@extends('layouts.panel')

@section('title', 'Edit Harga Product')

@section('content')

<div class="bg-white rounded-2xl shadow p-6 max-w-lg mx-auto">

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-semibold">Edit Harga Product</h3>
    </div>

    <div class="bg-gray-50 border border-gray-200 rounded-xl p-5 mb-6">
        <p class="text-sm text-gray-600 mb-1">Supplier</p>
        <p class="font-medium text-lg">
            {{ $supplier->kode_supplier }} - {{ $supplier->nama_supplier }}
        </p>
        
        <p class="text-sm text-gray-600 mt-4 mb-1">Produk</p>
        <p class="font-medium text-lg">
            {{ $product->name ?? $product->nama_produk ?? 'Produk #' . $product->id }}
        </p>
    </div>

    @php
        $adaKhusus = (float) ($product->pivot->price ?? 0) > 0;
        $belumAdaHarga = ! $adaKhusus && (float) $product->harga_beli <= 0;
    @endphp

    @if($belumAdaHarga)
        {{-- Produk baru: belum ada harga. Harga diajukan lewat Input Manual Perubahan Harga, bukan diketik di sini. --}}
        <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-900 p-4 mb-6 text-sm">
            <b>Produk ini belum punya harga.</b> Produk otomatis masuk ke Penyesuaian Harga (Input Manual Perubahan Harga) untuk supplier ini.
            Harga diisi di sana, lalu ACC Beli dan ACC Jual; setelah itu harganya muncul di sini.
        </div>
        <a href="{{ route('supplier-product.index', ['supplier' => $supplier->id]) }}"
           class="block bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-3 rounded-lg text-center transition">Kembali</a>
    @else
    <form action="{{ route('supplier-product.update', [$supplier->id, $product->id]) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                Harga khusus supplier (Rp)
            </label>
            <input type="number" 
                   name="price" 
                   value="{{ old('price', (float) $product->pivot->price > 0 ? $product->pivot->price : '') }}"
                   step="0.01" 
                   min="0"
                   placeholder="Kosong = ikut Harga Beli produk"
                   class="w-full border border-gray-300 rounded-lg px-4 py-3 text-lg focus:outline-none focus:border-blue-500">
            <p class="text-xs text-gray-500 mt-2">Harga beli produk saat ini: Rp {{ number_format((float) $product->harga_beli, 0, ',', '.') }}. Kosongkan kolom ini bila harga mengikuti produk.</p>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="flex-1 bg-blue-500 hover:bg-blue-600 text-white font-medium py-3 rounded-lg transition">
                Simpan Perubahan Harga
            </button>
            
            <a href="{{ route('supplier-product.index', ['supplier' => $supplier->id]) }}" 
               class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-3 rounded-lg text-center transition">
                Kembali
            </a>
        </div>
    </form>
    @endif

</div>

@endsection