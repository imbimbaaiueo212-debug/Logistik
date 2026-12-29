@extends('layouts.panel')

@section('title', 'New Item')

@section('content')
@include('partials.page-header', [
    'title'     => 'New Item',
    'subtitle'  => 'Item baru yang belum masuk Master Produk, dikelompokkan per Tanggal Rilis (satu wadah, satu bukti). Setelah disetujui, item pindah ke menu Update Item.',
    'primary'   => ['url' => route('items.create'), 'label' => 'Tambah Item'],
    'secondary' => ['url' => route('items.semua'), 'label' => 'Semua Item'],
])

@include('partials.flash')
@if(session('item_baru'))
    <div class="mb-4 p-3 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded-xl text-sm">Item <b>{{ session('item_baru') }}</b> belum punya harga. Harga diisi lewat Quotation.</div>
@endif
@if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-700 rounded-xl text-sm">{{ $errors->first() }}</div>@endif

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $bulanNama = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $statusPilihan = ['menunggu' => 'Ada yang menunggu persetujuan', 'ditolak' => 'Ada yang ditolak', 'disetujui' => 'Disetujui semua'];
@endphp

<form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-4">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm text-gray-600 mb-1">Tahun</label>
            <select name="tahun" class="{{ $inp }} w-full">
                <option value="">Semua tahun</option>
                @foreach($tahunList as $t) <option value="{{ $t }}" @selected((string) request('tahun') === (string) $t)>{{ $t }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 mb-1">Bulan rilis</label>
            <select name="bulan" class="{{ $inp }} w-full">
                <option value="">Semua bulan</option>
                @foreach($bulanNama as $n => $nm) <option value="{{ $n }}" @selected((string) request('bulan') === (string) $n)>{{ $nm }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 mb-1">Status</label>
            <select name="status" class="{{ $inp }} w-full">
                <option value="">Semua status</option>
                @foreach($statusPilihan as $k => $lb) <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lb }}</option> @endforeach
            </select>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-3">
        <button class="bg-[#162749] text-white px-5 py-2.5 rounded-xl text-sm">Terapkan filter</button>
        <a href="{{ route('items.index') }}" class="text-sm text-gray-500">Reset</a>
        <span class="flex-1"></span>
        <a href="{{ route('items.export') }}" class="text-sm border border-green-600 text-green-700 px-4 py-2 rounded-xl hover:bg-green-50">Export</a>
        <form action="{{ route('items.import') }}" method="POST" enctype="multipart/form-data" class="flex gap-2 items-center">
            @csrf
            <input type="file" name="file" required class="border p-1 rounded text-sm">
            <button class="bg-blue-500 text-white px-3 py-1.5 rounded-xl text-sm" onclick="return confirm('Import item? Label yang sudah ada diperbarui, label baru dibuat. Kolom harga diabaikan.')">Import</button>
        </form>
    </div>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 text-xs">
            <tr>
                <th class="px-4 py-3 text-left">No</th>
                <th class="px-4 py-3 text-left">Wadah Item</th>
                <th class="px-4 py-3 text-left">Tanggal Rilis</th>
                <th class="px-4 py-3 text-right">Jumlah Item</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-left">Bukti</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($wadah as $w)
                @php $tgl = \Carbon\Carbon::parse($w->tgl); $bukti = $buktiWadah[$w->tgl] ?? null; @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-500">{{ $wadah->firstItem() + $loop->index }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('items.rilis', $w->tgl) }}" class="font-semibold text-[#162749] hover:text-[#E85D2A]">ITEM RILIS {{ strtoupper($tgl->translatedFormat('j F Y')) }}</a>
                        <div class="text-[11px] text-gray-400">Wadah tahun {{ $tgl->format('Y') }}</div>
                    </td>
                    <td class="px-4 py-3 font-semibold"><a href="{{ route('items.rilis', $w->tgl) }}" class="hover:text-[#E85D2A]">{{ $tgl->translatedFormat('j F Y') }}</a></td>
                    <td class="px-4 py-3 text-right font-semibold">{{ $w->total }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if((int) $w->menunggu > 0)<span class="inline-block px-2 py-0.5 rounded-full text-xs bg-amber-100 text-amber-800">{{ $w->menunggu }} menunggu persetujuan</span>@endif
                        @if((int) $w->ditolak > 0)<span class="inline-block px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-800">{{ $w->ditolak }} ditolak</span>@endif
                        @if((int) $w->menunggu === 0 && (int) $w->ditolak === 0)<span class="inline-block px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-800">Disetujui semua</span>@endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if($bukti)
                            <a href="{{ route('items.wadah.bukti', $w->tgl) }}" target="_blank" class="text-blue-600 underline text-xs">Lihat bukti</a>
                        @elseif((int) $w->menunggu + (int) $w->ditolak > 0)
                            <span class="text-xs text-red-600 font-medium">Belum ada bukti</span>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada item. Klik "Tambah Item" di kanan atas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3 text-sm text-gray-500">
    Menampilkan {{ $wadah->firstItem() ?? 0 }} sampai {{ $wadah->lastItem() ?? 0 }} dari {{ $wadah->total() }} wadah
</div>
<div class="mt-2">{{ $wadah->links() }}</div>
@endsection
