@extends('layouts.panel')

@section('title', 'Supplier Product')

@section('content')

<div class="bg-white rounded-2xl shadow p-6">

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg">
            {!! \App\Support\HtmlAman::bersih(session('success')) !!}
        </div>
    @endif

    <div class="flex justify-between mb-6">
        <h3 class="text-xl font-semibold">Supplier - Product Relation</h3>
        <form action="{{ route('supplier-product.dari-penerimaan') }}" method="POST"
              onsubmit="return confirm('Isi relasi supplier-produk otomatis dari data Penerimaan Barang? Relasi dan harga yang sudah ada tidak diubah.')">
            @csrf
            <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg text-sm">Isi dari Penerimaan</button>
        </form>
    </div>

    <!-- Form Tambah Relasi -->
    <div class="bg-gray-50 border border-gray-200 rounded-xl p-5 mb-8">
        @php
            $supTerpilih = !empty($filterId) ? $suppliers->firstWhere('id', $filterId) : null;
            $sudahAda = $supTerpilih ? $supTerpilih->products->pluck('id')->all() : [];
        @endphp
        <div class="flex items-center justify-between mb-4">
            <h4 class="font-medium">Tambah Produk ke {{ $supTerpilih ? $supTerpilih->nama_supplier : 'Supplier' }}</h4>
            @if($supTerpilih)
                <a href="{{ route('items.create', ['supplier' => $supTerpilih->id]) }}"
                   class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm">+ Buat Produk Baru</a>
            @endif
        </div>
        @if($supTerpilih)
            <p class="text-xs text-gray-500 mb-3">Produk sudah ada di Master? Pilih dari daftar di bawah. Belum ada? Klik <b>Buat Produk Baru</b>: produk dibuat tanpa harga. Produk baru otomatis masuk ke Quotation (Input Manual Perubahan Harga) untuk supplier ini; harganya diisi di sana, lalu ACC Beli dan ACC Jual.</p>
        @endif

        <form action="{{ route('supplier-product.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

                <div class="md:col-span-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                    @if($supTerpilih)
                        {{-- Dari menu supplier tertentu: supplier dikunci, produk yang ditambah hanya untuk supplier ini --}}
                        <input type="hidden" name="supplier_id" value="{{ $supTerpilih->id }}">
                        <div class="w-full border border-gray-200 bg-gray-100 rounded-lg px-4 py-2 text-gray-700">
                            {{ $supTerpilih->kode_supplier }} - {{ $supTerpilih->nama_supplier }}
                        </div>
                    @else
                        <select name="supplier_id" autocomplete="off"
                                class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500"
                                required>
                            <option value="">-- Pilih Supplier --</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">
                                    {{ $supplier->kode_supplier }} - {{ $supplier->nama_supplier }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="md:col-span-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Produk</label>
                    <select name="product_id" autocomplete="off" id="pilih-produk"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500"
                            required onchange="isiHarga(this)">
                        <option value="">-- Pilih Produk --</option>
                        @foreach ($products as $product)
                            @continue(in_array($product->id, $sudahAda, true))
                            <option value="{{ $product->id }}" data-harga="{{ (float) $product->harga_beli }}">
                                {{ $product->name ?? $product->nama_produk ?? 'Produk #' . $product->id }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($supTerpilih)
                <div class="md:col-span-3 flex items-end">
                    <p class="text-xs text-gray-500">Tanpa harga: harga beli mengikuti Master Produk dan baru ada setelah Quotation di-ACC.</p>
                </div>
                @else
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Harga khusus supplier</label>
                    <input type="number" id="harga-khusus" name="price" step="0.01" min="0"
                           placeholder="Kosong = ikut Harga Beli produk"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
                    <p id="harga-produk" class="text-xs text-gray-500 mt-1"></p>
                </div>
                @endif

                <div class="md:col-span-1 flex items-end">
                    <button type="submit"
                            class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg w-full">
                        Tambah
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Daftar Relasi Supplier & Produk -->
    <div class="flex items-center justify-between mb-4">
        <h4 class="text-lg font-medium">
            @if(!empty($filterId))
                Produk Supplier: {{ optional($daftar->first())->nama_supplier }}
            @else
                Daftar Relasi Supplier dan Produk
            @endif
        </h4>
        @if(!empty($filterId))
            <a href="{{ route('supplier-product.index') }}" class="text-sm text-blue-700 underline">Tampilkan semua supplier</a>
        @endif
    </div>

    @forelse ($daftar as $supplier)
        <div class="mb-8">
            <div class="bg-gray-100 px-5 py-3 rounded-t-xl font-medium flex items-center justify-between">
                <span>{{ $supplier->kode_supplier }} — {{ $supplier->nama_supplier }}</span>
                <a href="{{ route('supplier-detail.index', ['edit' => $supplier->id]) }}"
                   class="bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded text-xs font-normal">Edit Supplier</a>
            </div>

            @if ($supplier->products->isNotEmpty())
                <div class="flex items-center gap-3 flex-wrap px-4 py-3 border-x border-gray-200 bg-white">
                    <input type="search" autocomplete="off" placeholder="Cari produk di supplier ini (nama atau catatan)..."
                           class="cari-produk-supplier w-full md:w-96 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-blue-500"
                           data-tabel="tabel-supplier-{{ $supplier->id }}">
                    <span class="text-xs text-gray-500" id="jml-tabel-supplier-{{ $supplier->id }}">{{ $supplier->products->count() }} produk</span>
                </div>
                <table class="w-full border border-gray-200" id="tabel-supplier-{{ $supplier->id }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="p-3 text-left border-b">No</th>
                            <th class="p-3 text-left border-b">Nama Produk</th>
                            <th class="p-3 text-right border-b" title="Minimum Order Quantity (diatur di Data Item)">MOQ</th>
                            <th class="p-3 text-right border-b">Harga</th>
                            <th class="p-3 text-center border-b w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($supplier->products->sortByDesc(fn ($pr) => $urutan[$supplier->id . '-' . $pr->id] ?? $pr->id)->values() as $index => $product)
                            <tr class="border-t hover:bg-gray-50 baris-produk" data-cari="{{ mb_strtolower(($product->name ?? $product->nama_produk ?? '') . ' ' . ($product->label ?? '') . ' ' . ($product->sku ?? '') . ' ' . ($catatan[$supplier->id . '-' . $product->id] ?? '')) }}">
                                <td class="p-3 no-urut">{{ $index + 1 }}</td>
                                <td class="p-3">
                                    {{ $product->name ?? $product->nama_produk ?? 'Produk #' . $product->id }}
                                    @if(($statusItem[$product->id] ?? null) === 'menunggu')
                                        <span class="ml-1 inline-block text-[11px] bg-yellow-100 text-yellow-800 border border-yellow-300 rounded px-1.5 py-0.5">Menunggu persetujuan</span>
                                    @endif
                                    @if(!empty($catatan[$supplier->id . '-' . $product->id]))
                                        <span class="block text-[11px] text-orange-600">Catatan: {{ $catatan[$supplier->id . '-' . $product->id] }}</span>
                                    @endif
                                </td>
                                <td class="p-3 text-right text-gray-700">{{ ! empty($moq[$supplier->id . '-' . $product->id]) ? number_format($moq[$supplier->id . '-' . $product->id], 0, ',', '.') : '-' }}</td>
                                <td class="p-3 text-right font-medium">
                                    @php $khusus = (float) ($product->pivot->price ?? 0) > 0; @endphp
                                    @if(!$khusus && (float) $product->harga_beli <= 0)
                                        <span class="text-gray-400">Belum ada harga</span>
                                        <span class="block text-[11px] font-normal text-gray-400">masuk Quotation</span>
                                    @else
                                        Rp {{ number_format($khusus ? $product->pivot->price : (float) $product->harga_beli, 0, ',', '.') }}
                                        <span class="block text-[11px] font-normal {{ $khusus ? 'text-orange-600' : 'text-gray-400' }}">{{ $khusus ? 'harga khusus supplier' : 'ikut harga produk' }}</span>
                                    @endif
                                </td>
                                <td class="p-3 flex gap-2 justify-center">
                                    @if(!empty($itemIds[$product->id]))
                                        <a href="{{ route('items.edit', ['item' => $itemIds[$product->id], 'supplier' => $supplier->id]) }}"
                                           class="bg-blue-500 hover:bg-blue-600 px-4 py-1 rounded text-white text-sm">
                                            Edit
                                        </a>
                                    @endif
                                    {{-- harga tidak diubah di sini: perubahan harga lewat Quotation Beli dan Jual --}}

                                    <!-- Hapus -->
                                    <form action="{{ route('supplier-product.destroy', [$supplier->id, $product->id]) }}" 
                                          method="POST" 
                                          onsubmit="return confirm('Yakin ingin menghapus produk ini dari supplier?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="bg-red-500 hover:bg-red-600 px-4 py-1 rounded text-white text-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="border border-dashed border-gray-300 rounded-b-xl p-8 text-center text-gray-500">
                    Belum ada produk yang ditambahkan untuk supplier ini.
                </div>
            @endif
        </div>
    @empty
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center text-gray-500">
            Belum ada data supplier.
        </div>
    @endforelse

</div>

<script>
document.addEventListener('input', function (e) {
    var k = e.target; if (!k.classList || !k.classList.contains('cari-produk-supplier')) return;
    var tabel = document.getElementById(k.dataset.tabel); if (!tabel) return;
    var kata = k.value.toLowerCase().trim().split(/\s+/).filter(Boolean), n = 0;
    tabel.querySelectorAll('tbody tr.baris-produk').forEach(function (tr) {
        var teks = tr.dataset.cari || '';
        var cocok = kata.every(function (w) { return teks.indexOf(w) !== -1; });
        tr.style.display = cocok ? '' : 'none';
        if (cocok) { n++; var no = tr.querySelector('.no-urut'); if (no) no.textContent = n; }
    });
    var info = document.getElementById('jml-' + k.dataset.tabel);
    var total = tabel.querySelectorAll('tbody tr.baris-produk').length;
    if (info) info.textContent = kata.length ? (n + ' dari ' + total + ' produk' + (n === 0 ? ' — tidak ditemukan' : '')) : (total + ' produk');
});
function isiHarga(sel) {
    const o = sel.options[sel.selectedIndex];
    const h = parseFloat(o && o.dataset ? o.dataset.harga : 0) || 0;
    const el = document.getElementById('harga-produk'); if (!el) return;
    el.textContent = h > 0 ? 'Harga beli produk: Rp ' + h.toLocaleString('id-ID') : '';
}
</script>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { width: 100% !important; }
    .select2-container .select2-selection--single { height: 42px; border: 1px solid #d1d5db; border-radius: 0.5rem; background: #fff; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 40px; font-size: 0.875rem; padding-left: 16px; padding-right: 36px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; }
    .select2-dropdown { border-radius: 0.5rem !important; border: 1px solid #e5e7eb !important; font-size: 0.875rem; }
    .select2-container--default .select2-results__option--highlighted[aria-selected] { background: #162749; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(function () {
    var $ = window.jQuery;
    var el = document.getElementById('pilih-produk');
    if (!$ || !$.fn.select2 || !el) { return; }   // Select2 gagal dimuat: tetap dropdown biasa
    $(el).select2({ width: '100%', placeholder: '-- Pilih Produk --', language: {
        noResults: function () { return 'Produk tidak ditemukan'; },
        searching: function () { return 'Mencari...'; }
    } }).on('select2:select select2:clear', function () { isiHarga(el); });
    $(document).on('select2:open', function () {
        var c = document.querySelector('.select2-container--open .select2-search__field'); if (c) { c.focus(); }
    });
})();
</script>
@endpush

@endsection
