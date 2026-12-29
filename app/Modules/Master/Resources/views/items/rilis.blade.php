@extends('layouts.panel')

@section('title', 'Item Rilis ' . \Carbon\Carbon::parse($tgl)->format('d/m/Y'))

@section('content')
@include('partials.page-header', [
    'title'     => 'Item Rilis ' . \Carbon\Carbon::parse($tgl)->translatedFormat('j F Y'),
    'subtitle'  => $total . ' Item dalam wadah ini.',
    'back'      => route('items.index'),
    'backLabel' => 'Kembali',
    'primary'   => ['url' => route('items.create'), 'label' => 'Tambah Item'],
])

@include('partials.flash')
@if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-700 rounded-xl text-sm">{{ $errors->first() }}</div>@endif

@if($bukti)
<div class="mb-3 text-sm text-gray-600">Bukti Harga Beli: <a href="{{ route('items.wadah.bukti', $tgl) }}" target="_blank" class="text-blue-600 underline">{{ $bukti['nama'] }}</a></div>
@elseif($pending->isNotEmpty())
<div class="mb-3 text-sm text-red-600 font-medium">Wadah ini belum punya bukti. Upload lewat Edit salah satu Item (satu bukti berlaku untuk semua Item di wadah).</div>
@endif

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
    <form method="GET" class="flex flex-wrap gap-3 mb-4 items-end">
        <div>
            <label class="block text-sm text-gray-600 mb-1">Cari (label / nama / SKU)</label>
            <input type="text" name="cari" value="{{ request('cari') }}" class="border border-gray-300 rounded-xl px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm text-gray-600 mb-1">Tampilkan</label>
            <select name="per_page" class="border border-gray-300 rounded-xl px-3 py-2 text-sm">
                @foreach([50, 100, 250, 500] as $n)<option value="{{ $n }}" @selected($perPage == $n)>{{ $n }}</option>@endforeach
            </select>
        </div>
        <button class="bg-[#162749] text-white px-5 py-2 rounded-xl text-sm">Filter</button>
        <a href="{{ route('items.rilis', $tgl) }}" class="text-sm text-gray-500 py-2">Reset</a>
    </form>

    @include('master::items._tabel_ringkas', ['items' => $items, 'nomorAwal' => $items->firstItem() ?? 1])

    <div class="mt-4 flex justify-between items-center">
        <span class="text-sm text-gray-600">Menampilkan {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} dari {{ number_format($items->total(), 0, ',', '.') }} data</span>
        {{ $items->links() }}
    </div>
</div>
@endsection
