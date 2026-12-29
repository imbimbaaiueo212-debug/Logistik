@extends('layouts.panel')

@section('title', 'Cek Produk Duplikat')

@section('content')
<div class="bg-white p-6 rounded-2xl shadow">

    @if(session('success')) <div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ session('error') }}</div> @endif

    <div class="flex justify-between items-start gap-3 mb-2">
        <div>
            <h3 class="text-xl font-semibold">Cek Produk Duplikat</h3>
            <p class="text-sm text-gray-500">Produk dengan SKU / Label yang sama. Satu produk per SKU selalu disimpan.</p>
        </div>
        <div class="flex gap-2">
            @if($totalHapus > 0)
            <form method="POST" action="{{ route('products.duplikat.hapus-semua') }}"
                  onsubmit="return confirm('Hapus {{ $totalHapus }} produk duplikat yang aman? Satu produk per SKU tetap disimpan. Tidak bisa dibatalkan.')">
                @csrf
                <button class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded">Hapus Semua Duplikat Aman ({{ $totalHapus }})</button>
            </form>
            @endif
            <a href="{{ route('products.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded">Kembali</a>
        </div>
    </div>

    <p class="text-sm mb-4">
        Ditemukan <b>{{ $grup->count() }}</b> SKU duplikat, <b>{{ $totalHapus }}</b> produk aman dihapus.
        @if($tanpaSku) <span class="text-gray-500">({{ $tanpaSku }} produk tanpa SKU tidak diperiksa)</span> @endif
    </p>

    @forelse($grup as $kode => $baris)
    @php $r = $rencana[$kode]; @endphp
    <div class="border rounded-xl mb-4 overflow-hidden">
        <div class="bg-gray-50 px-4 py-2 flex flex-wrap items-center gap-2">
            <span class="font-semibold">SKU {{ $kode }}</span>
            <span class="text-gray-500 text-sm">{{ $baris->count() }} baris</span>
            @if($r['namaSama'])
                <span class="text-xs bg-blue-100 text-blue-700 rounded px-2 py-0.5">nama sama</span>
            @else
                <span class="text-xs bg-amber-100 text-amber-800 rounded px-2 py-0.5">nama beda, produk berbeda memakai SKU yang sama: putuskan manual</span>
            @endif
            @if($r['manual'])
                <span class="text-xs bg-red-100 text-red-700 rounded px-2 py-0.5">ada baris yang sedang dipakai</span>
            @endif
        </div>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500">
                    <th class="px-4 py-2">ID</th>
                    <th>Nama</th>
                    <th>Satuan</th>
                    <th>Harga Beli</th>
                    <th>Dibuat</th>
                    <th>Dipakai di</th>
                    <th class="text-center">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($baris as $p)
                @php
                    $dipakai = $pakai[(int) $p->id] ?? [];
                    $akanHapus = in_array((int) $p->id, $r['hapus'], true);
                    $disimpan  = $r['simpan'] === (int) $p->id;
                @endphp
                <tr class="border-t align-top {{ $akanHapus ? 'bg-red-50' : '' }}">
                    <td class="px-4 py-2">#{{ $p->id }}</td>
                    <td class="py-2 pr-2">{{ $p->name }}@if($p->item_dihapus_pada) <span class="text-xs text-gray-400">(disembunyikan)</span>@endif</td>
                    <td>{{ $p->satuan ?: '-' }}</td>
                    <td>{{ $p->harga_beli !== null ? number_format($p->harga_beli, 0, ',', '.') : '-' }}</td>
                    <td>{{ optional($p->created_at)->format('d/m/Y H:i:s') }}</td>
                    <td>
                        @forelse($dipakai as $tabel => $n)
                            <span class="inline-block {{ $tabel === 'items' ? 'bg-gray-100 text-gray-600' : 'bg-amber-100 text-amber-800' }} rounded px-2 py-0.5 text-xs mr-1 mb-1">{{ $tabel }} ({{ $n }})</span>
                        @empty
                            <span class="text-gray-400">tidak dipakai</span>
                        @endforelse
                    </td>
                    <td class="text-center">
                        @if($akanHapus)
                        <form method="POST" action="{{ route('products.duplikat.hapus', $p->id) }}"
                              onsubmit="return confirm('Hapus produk #{{ $p->id }} ({{ addslashes($p->name) }})? Tidak bisa dibatalkan.')">
                            @csrf
                            <button class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-xs">Hapus</button>
                        </form>
                        @elseif($disimpan)
                            <span class="text-xs bg-green-100 text-green-700 rounded px-2 py-0.5">disimpan</span>
                        @else
                            <span class="text-xs text-gray-400">tidak diubah</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @empty
        <div class="p-6 text-center text-gray-500 border rounded-xl">Tidak ada produk duplikat.</div>
    @endforelse

    <p class="text-xs text-gray-500 mt-4">
        Catatan: "dipakai di" membaca semua tabel yang punya kolom product_id / produk_id. Baris Item (tabel items) milik produk
        yang dihapus ikut dihapus. Kolom daftar ID (product_ids) tidak ikut diperiksa.
    </p>
</div>
@endsection
