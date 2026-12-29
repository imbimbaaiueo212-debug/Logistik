@extends('layouts.panel')

@section('title', 'Tambah Penerimaan')

@section('content')
@include('partials.page-header', [
    'title'     => 'Tambah Penerimaan',
    'subtitle'  => 'Catat penerimaan barang tanpa PO (manual, tanpa import Excel). Untuk barang yang dipesan lewat PO, pakai "Penerimaan dari PO".',
    'back'      => route('penerimaan-barang.tahun'),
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

<form method="POST" action="{{ route('penerimaan-barang.store') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
    @csrf
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Sumber <span class="text-red-600">*</span></label>
            <select name="sumber" required class="{{ $inp }}">
                <option value="mba" @selected(old('sumber') === 'mba')>Penerimaan MBA</option>
                <option value="majalah" @selected(old('sumber') === 'majalah')>Penerimaan Majalah</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Tanggal <span class="text-red-600">*</span></label>
            <input type="date" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required class="{{ $inp }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">No Faktur</label>
            <input type="text" name="no_faktur" value="{{ old('no_faktur') }}" maxlength="80" class="{{ $inp }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">No. Surat Jalan</label>
            <input type="text" name="no_surat_jalan" value="{{ old('no_surat_jalan') }}" maxlength="80" class="{{ $inp }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Label / SKU <span class="text-red-600">*</span></label>
            <input type="text" name="label" id="label" list="daftar-label" value="{{ old('label') }}" maxlength="80" required autocomplete="off" class="{{ $inp }}" placeholder="mis. B1A">
            <datalist id="daftar-label">
                @foreach($produk as $p)
                    <option value="{{ $p->label }}">{{ $p->name }}</option>
                @endforeach
            </datalist>
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-gray-600 mb-1">Nama Barang</label>
            <input type="text" name="nama_barang" id="nama_barang" value="{{ old('nama_barang') }}" maxlength="255" class="{{ $inp }}" placeholder="kosong = pakai nama dari Master Produk">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Jumlah <span class="text-red-600">*</span></label>
            <input type="number" name="jumlah" value="{{ old('jumlah') }}" step="1" required class="{{ $inp }}">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Supplier</label>
            <input type="text" name="supplier" value="{{ old('supplier') }}" maxlength="150" class="{{ $inp }}" placeholder="kosong = sesuai sumber">
        </div>
        <div class="md:col-span-3">
            <label class="block text-xs font-medium text-gray-600 mb-1">Keterangan</label>
            <input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="2000" class="{{ $inp }}">
        </div>
    </div>

    <div class="mt-4 flex items-center gap-3">
        <button class="bg-[#E85D2A] text-white px-5 py-2.5 rounded-xl text-sm">Simpan Penerimaan</button>
        <a href="{{ route('penerimaan-barang.tahun') }}" class="text-sm text-gray-500">Batal</a>
    </div>
</form>

<script>
(function () {
    var peta = {
        @foreach($produk as $p)
        {!! json_encode($p->label) !!}: {!! json_encode($p->name) !!},
        @endforeach
    };
    var label = document.getElementById('label'), nama = document.getElementById('nama_barang');
    label.addEventListener('change', function () {
        if (!nama.value && peta[label.value]) { nama.placeholder = 'Master: ' + peta[label.value]; }
    });
})();
</script>
@endsection
