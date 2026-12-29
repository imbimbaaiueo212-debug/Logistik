@extends('layouts.panel')

@section('title', 'Item')

@section('content')
<div class="bg-white rounded-2xl shadow p-6">
    @if(session('success'))<div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>@endif
    @if(session('item_baru'))
        <div class="mb-4 p-3 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded flex items-center justify-between gap-3">
            <span>Item <b>{{ session('item_baru') }}</b> belum punya harga. Harga diisi lewat Penyesuaian Harga.</span>
            <a href="{{ route('penyesuaian-harga.index') }}" class="bg-yellow-500 text-white px-3 py-1 rounded whitespace-nowrap">Buka Penyesuaian Harga Beli</a>
        </div>
    @endif
    @if(session('error'))<div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ $errors->first() }}</div>@endif

    <div class="flex flex-wrap justify-between gap-3 mb-2 items-center">
        <div>
            <h3 class="text-xl font-semibold">Item</h3>
            <p class="text-sm text-gray-500">Data produk tanpa harga. Perubahan di sini otomatis tampil di Master Produk (Rekap). Harga hanya lewat Penyesuaian Harga.</p>
        </div>
        <div class="flex gap-2 items-center">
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
        <a href="{{ route('items.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded">Reset</a>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th class="p-2">No</th><th class="p-2">Jenis</th><th class="p-2">Kategori</th><th class="p-2">Sub Kategori</th>
                    <th class="p-2">Label</th><th class="p-2">SKU</th><th class="p-2">Nama Produk</th><th class="p-2">Satuan</th>
                    <th class="p-2 text-right">Berat Satuan</th><th class="p-2 text-right">Berat Paket</th><th class="p-2 text-right">Isi</th><th class="p-2">Satuan Jual</th><th class="p-2 text-right">Isi Jual</th>
                    <th class="p-2">Tgl Rilis</th><th class="p-2">Harga</th><th class="p-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($items as $i => $it)
                <tr class="border-b hover:bg-gray-50">
                    <td class="p-2">{{ $items->firstItem() + $i }}</td>
                    <td class="p-2">{{ $it->jenis }}</td>
                    <td class="p-2">{{ $it->kategori }}</td>
                    <td class="p-2">{{ $it->sub_kategori }}</td>
                    <td class="p-2 font-medium">{{ $it->label }}</td>
                    <td class="p-2">{{ $it->sku }}</td>
                    <td class="p-2">{{ $it->name }}</td>
                    <td class="p-2">{{ $it->satuan }}</td>
                    <td class="p-2 text-right">{{ $it->berat_satuan !== null ? rtrim(rtrim(number_format($it->berat_satuan, 3, ',', '.'), '0'), ',') : '' }}</td>
                    <td class="p-2 text-right">{{ $it->berat_paket !== null ? rtrim(rtrim(number_format($it->berat_paket, 3, ',', '.'), '0'), ',') : '' }}</td>
                    <td class="p-2 text-right">{{ $it->isi }}</td>
                    <td class="p-2">{{ $it->satuan_jual }}</td>
                    <td class="p-2 text-right">{{ $it->isi_jual }}</td>
                    <td class="p-2">{{ $it->tanggal_rilis ? \Carbon\Carbon::parse($it->tanggal_rilis)->format('d/m/Y') : '-' }}</td>
                    <td class="p-2 whitespace-nowrap">
                        @if(! $it->produk || (float) $it->produk->harga_beli <= 0)
                            <a href="{{ route('penyesuaian-harga.index') }}" class="text-xs bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded" title="Isi lewat Penyesuaian Harga Beli">Belum ada harga</a>
                        @else
                            <span class="text-xs text-green-700">Ada</span>
                        @endif
                    </td>
                    <td class="p-2 whitespace-nowrap">
                        <a href="{{ route('items.edit', $it) }}" class="text-blue-600 hover:underline">Edit</a>
                        <form action="{{ route('items.destroy', $it) }}" method="POST" class="inline" onsubmit="return confirm('Hapus item {{ $it->label }}? Produknya hilang dari Master Produk (Rekap); riwayat harga dan order tetap tersimpan.')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 hover:underline ml-2">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="16" class="p-6 text-center text-gray-400">Belum ada item.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-between items-center">
        <span class="text-sm text-gray-600">Menampilkan {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} dari {{ number_format($items->total(), 0, ',', '.') }} data</span>
        {{ $items->links() }}
    </div>
</div>
@endsection
