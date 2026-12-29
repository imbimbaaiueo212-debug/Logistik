@extends('layouts.panel')

@section('title', 'Semua Item')

@section('content')
<div class="bg-white rounded-2xl shadow p-6">
    @if(session('success'))<div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{!! \App\Support\HtmlAman::bersih(session('success')) !!}</div>@endif
    @if(session('item_baru'))
        <div class="mb-4 p-3 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded flex items-center justify-between gap-3">
            <span>Item <b>{{ session('item_baru') }}</b> belum punya harga. Harga diisi lewat Quotation.</span>
            <a href="{{ route('penyesuaian-harga.index') }}" class="bg-yellow-500 text-white px-3 py-1 rounded whitespace-nowrap">Buka Quotation Beli</a>
        </div>
    @endif
    @if(session('error'))<div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ $errors->first() }}</div>@endif

    <div class="flex flex-wrap justify-between gap-3 mb-2 items-center">
        <div>
            <h3 class="text-xl font-semibold">Item</h3>
            <p class="text-sm text-gray-500">Data produk tanpa harga. Perubahan di sini otomatis tampil di Master Produk (Rekap). Harga hanya lewat Quotation.</p>
        </div>
        <div class="flex gap-2 items-center">
            <a href="{{ route('items.index') }}" class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 6l-6 6 6 6"/></svg> Kembali</a>
            <a href="{{ route('items.export') }}" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">Export</a>
            <form action="{{ route('items.import') }}" method="POST" enctype="multipart/form-data" class="flex gap-2">
                @csrf
                <input type="file" name="file" required class="border p-1 rounded">
                <button class="bg-blue-500 text-white px-3 rounded" onclick="return confirm('Import item? Label yang sudah ada diperbarui, label baru dibuat. Kolom harga diabaikan.')">Import</button>
            </form>
            <a href="{{ route('items.create') }}" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">+ Tambah</a>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap gap-3 my-5 items-end">
        @foreach([['jenis', 'Jenis', $jenisList], ['kategori', 'Kategori', $kategoriList], ['sub_kategori', 'Sub Kategori', $subKategoriList]] as [$nm, $lb, $daftar])
            <div>
                <label class="block text-sm font-medium mb-1">{{ $lb }}</label>
                <select name="{{ $nm }}" class="border rounded px-3 py-2">
                    <option value="">Semua</option>
                    @foreach($daftar as $v)<option value="{{ $v }}" @selected(request($nm) == $v)>{{ $v }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <div>
            <label class="block text-sm font-medium mb-1">Cari (label / nama / SKU)</label>
            <input type="text" name="cari" value="{{ request('cari') }}" class="border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Tampilkan</label>
            <select name="per_page" class="border rounded px-3 py-2">
                @foreach([20, 50, 100, 250, 500] as $n)<option value="{{ $n }}" @selected($perPage == $n)>{{ $n }}</option>@endforeach
            </select>
        </div>
        <button class="bg-blue-500 text-white px-4 py-2 rounded">Filter</button>
        <a href="{{ route('items.semua') }}" class="bg-gray-500 text-white px-4 py-2 rounded">Reset</a>
    </form>

    @include('master::items._tabel_ringkas', ['items' => $items, 'nomorAwal' => $items->firstItem() ?? 1])

    <div class="mt-4 flex justify-between items-center">
        <span class="text-sm text-gray-600">Menampilkan {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} dari {{ number_format($items->total(), 0, ',', '.') }} data</span>
        {{ $items->links() }}
    </div>
</div>
@endsection
