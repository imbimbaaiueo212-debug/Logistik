@extends('layouts.panel')

@section('title', 'MOQ - Minimum Order Quantity')

@section('content')
@php
    $inp = 'border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:border-blue-500';
    $lb = 'block text-xs font-medium text-gray-600 mb-1';
@endphp

<div class="bg-white rounded-2xl shadow p-6">
    <div class="mb-5">
        <h3 class="text-xl font-semibold">MOQ (Minimum Order Quantity)</h3>
        <p class="text-sm text-gray-500">Jumlah pesanan minimum dari supplier untuk setiap produk, dipakai saat Logistik memesan ke supplier. Data dari supplier dimasukkan lewat Import Excel.</p>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg text-sm">{!! \App\Support\HtmlAman::bersih(session('success')) !!}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm">{{ $errors->first() }}</div>
    @endif

    @unless($ada)
        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg text-sm">Tabel MOQ belum dibuat. Jalankan file SQL <b>43-moq-supplier.sql</b> di phpMyAdmin, lalu muat ulang halaman ini.</div>
    @else

    {{-- Import dan tambah --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
        <form method="POST" action="{{ route('moq.import') }}" enctype="multipart/form-data" class="bg-gray-50 border border-gray-200 rounded-xl p-4">
            @csrf
            <div class="flex items-center justify-between mb-3">
                <div class="font-medium text-sm">Import MOQ dari supplier (Excel)</div>
                <a href="{{ route('moq.template') }}" class="text-xs text-blue-700 underline">Unduh template</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="{{ $lb }}">Supplier (bila file tidak punya kolom supplier)</label>
                    <select name="supplier_id" class="{{ $inp }} w-full">
                        <option value="">Ikuti kolom supplier di file</option>
                        @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->kode_supplier }} - {{ $s->nama_supplier }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $lb }}">File (.xlsx / .xls / .csv)</label>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="{{ $inp }} w-full">
                </div>
            </div>
            <p class="text-[11px] text-gray-500 mt-2">Kolom: <b>supplier</b> (kode atau nama), <b>label</b> (atau SKU), <b>moq</b>, <b>catatan</b> (boleh kosong). MOQ yang sudah ada diperbarui.</p>
            <button class="mt-3 bg-orange-500 hover:bg-orange-600 text-white px-5 py-2 rounded-lg text-sm">Import</button>
        </form>

        <form method="POST" action="{{ route('moq.store') }}" class="bg-gray-50 border border-gray-200 rounded-xl p-4">
            @csrf
            <div class="font-medium text-sm mb-3">Tambah / ubah satu MOQ</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="{{ $lb }}">Supplier</label>
                    <select name="supplier_id" required class="{{ $inp }} w-full">
                        <option value="">-- Pilih Supplier --</option>
                        @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected($filterSup === $s->id)>{{ $s->kode_supplier }} - {{ $s->nama_supplier }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $lb }}">Produk</label>
                    <select name="product_id" id="pilih-produk-moq" required class="{{ $inp }} w-full">
                        <option value="">-- Pilih Produk --</option>
                        @foreach($products as $p)<option value="{{ $p->id }}">{{ $p->label }} - {{ $p->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $lb }}">MOQ</label>
                    <input type="number" name="moq" min="1" required placeholder="mis. 500" class="{{ $inp }} w-full">
                </div>
                <div>
                    <label class="{{ $lb }}">Catatan (opsional)</label>
                    <input type="text" name="catatan" maxlength="190" class="{{ $inp }} w-full">
                </div>
            </div>
            <button class="mt-3 bg-blue-500 hover:bg-blue-600 text-white px-5 py-2 rounded-lg text-sm">Simpan</button>
        </form>
    </div>

    {{-- Filter --}}
    <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
        <div>
            <label class="{{ $lb }}">Supplier</label>
            <select name="supplier" class="{{ $inp }}">
                <option value="">Semua supplier</option>
                @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected($filterSup === $s->id)>{{ $s->kode_supplier }} - {{ $s->nama_supplier }}</option>@endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[220px]">
            <label class="{{ $lb }}">Cari</label>
            <input type="text" name="cari" value="{{ $cari }}" placeholder="label / SKU / nama produk" class="{{ $inp }} w-full">
        </div>
        <div>
            <label class="{{ $lb }}">Tampilkan</label>
            <select name="per_page" class="{{ $inp }}">@foreach([20, 50, 100] as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach</select>
        </div>
        <button class="bg-[#162749] text-white px-5 py-2 rounded-lg text-sm">Filter</button>
        <a href="{{ route('moq.index') }}" class="text-sm text-gray-500 py-2">Reset</a>
        <a href="{{ route('moq.export', request()->query()) }}" class="ml-auto bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm">Export Excel</a>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full border border-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="p-3 text-left border-b">No</th>
                    <th class="p-3 text-left border-b">Supplier</th>
                    <th class="p-3 text-left border-b">Label</th>
                    <th class="p-3 text-left border-b">Nama Produk</th>
                    <th class="p-3 text-right border-b">MOQ</th>
                    <th class="p-3 text-left border-b">Catatan</th>
                    <th class="p-3 text-center border-b">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($daftar as $i => $r)
                <tr class="border-t hover:bg-gray-50">
                    <td class="p-3">{{ $daftar->firstItem() + $i }}</td>
                    <td class="p-3 whitespace-nowrap">{{ $r->s_kode }} - {{ $r->s_nama }}</td>
                    <td class="p-3 whitespace-nowrap font-medium">{{ $r->p_label }}</td>
                    <td class="p-3">{{ $r->p_name }}</td>
                    <td class="p-3 text-right"><input form="f{{ $r->id }}" type="number" name="moq" min="1" value="{{ $r->moq }}" class="{{ $inp }} w-28 text-right"> <span class="text-xs text-gray-400">{{ $r->p_satuan }}</span></td>
                    <td class="p-3"><input form="f{{ $r->id }}" type="text" name="catatan" maxlength="190" value="{{ $r->catatan }}" class="{{ $inp }} w-full min-w-[140px]"></td>
                    <td class="p-3 whitespace-nowrap text-center">
                        <button form="f{{ $r->id }}" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-xs">Simpan</button>
                        <form method="POST" action="{{ route('moq.destroy', $r->id) }}" class="inline" onsubmit="return confirm('Hapus MOQ ini?')">@csrf @method('DELETE')
                            <button class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-xs">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-8 text-center text-gray-400">Belum ada data MOQ. Import dari file supplier atau tambah satu per satu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @foreach($daftar as $r)
        <form method="POST" action="{{ route('moq.update', $r->id) }}" id="f{{ $r->id }}" class="hidden">@csrf @method('PUT')</form>
    @endforeach
    <div class="mt-4">{{ $daftar->links() }}</div>
    @endunless
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { width: 100% !important; }
    .select2-container .select2-selection--single { height: 38px; border: 1px solid #d1d5db; border-radius: 0.5rem; background: #fff; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; font-size: 0.875rem; padding-left: 12px; padding-right: 32px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
    .select2-dropdown { border-radius: 0.5rem !important; border: 1px solid #e5e7eb !important; font-size: 0.875rem; }
    .select2-container--default .select2-results__option--highlighted[aria-selected] { background: #162749; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(function () {
    var $ = window.jQuery, el = document.getElementById('pilih-produk-moq');
    if (!$ || !$.fn.select2 || !el) { return; }   // Select2 gagal dimuat: tetap dropdown biasa
    $(el).select2({ width: '100%', placeholder: '-- Pilih Produk --', language: { noResults: function () { return 'Produk tidak ditemukan'; } } });
    $(document).on('select2:open', function () { var c = document.querySelector('.select2-container--open .select2-search__field'); if (c) { c.focus(); } });
})();
</script>
@endpush
