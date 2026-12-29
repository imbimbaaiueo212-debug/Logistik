@extends('layouts.app')

@section('title', 'Detail PO')

@section('content')

@php
    $rinci = app(\App\Modules\Pengadaan\Services\PoSelisih::class)->untuk($po);
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $siap = $rinci['siap'];
    $bolehKelola = auth()->check() && auth()->user()->hasModule('suplier');
@endphp

<div class="bg-white p-6 rounded-2xl shadow">

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
        <div>
            <h2 class="text-xl font-bold">Purchase Order #{{ $po->id }}
                <span class="{{ $rinci['status'][1] }} text-white text-xs px-3 py-1 rounded align-middle ml-2">{{ $rinci['status'][0] }}</span>
            </h2>
            <p><b>Supplier:</b> {{ $po->supplier->nama_supplier ?? $po->supplier->name ?? '-' }}</p>
            <p><b>Tanggal:</b> {{ $po->date }}</p>
        </div>

        @if($siap && $bolehKelola)
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('po.no-quot', $po->id) }}" class="flex items-center gap-2">
                @csrf
                <label class="text-sm text-gray-600">No. Quot.</label>
                <input type="text" name="no_quot" value="{{ $po->no_quot }}" placeholder="mis. 879" maxlength="30" class="border rounded-lg px-3 py-1.5 text-sm w-28">
                <button class="bg-gray-700 text-white px-3 py-1.5 rounded-lg text-sm">Simpan</button>
            </form>
            <form method="POST" action="{{ route('po.tautkan-otomatis', $po->id) }}">
                @csrf
                <button class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-sm" title="Tautkan penerimaan yang keterangannya memuat Quot. + nomor di samping dan labelnya sama dengan barang PO">Tautkan otomatis dari No. Quot.</button>
            </form>
        </div>
        @endif
    </div>

    @unless($siap)
        <div class="mb-4 p-3 bg-yellow-100 text-yellow-800 rounded text-sm">Kolom tautan penerimaan belum ada. Jalankan <code>php artisan migrate</code>.</div>
    @endunless

    <table class="w-full border mt-2 text-sm">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Barang</th>
                <th class="p-2 text-right">Harga</th>
                <th class="p-2 text-right">Pesan</th>
                <th class="p-2 text-right">Diterima</th>
                <th class="p-2 text-right">Sisa</th>
                <th class="p-2 text-right">Lebih</th>
                <th class="p-2 text-left">Status</th>
                <th class="p-2 text-right">Subtotal</th>
            </tr>
        </thead>

        <tbody>
            @foreach($rinci['baris'] as $b)
                @php $item = $b['item']; @endphp
                <tr class="border-t">
                    <td class="p-2">
                        <div class="font-medium">{{ $item->product->name ?? '-' }}</div>
                        <div class="text-xs text-gray-500">{{ $b['label'] ?: '-' }}</div>
                    </td>
                    <td class="p-2 text-right">Rp {{ $ang($item->price) }}</td>
                    <td class="p-2 text-right">{{ $ang($b['pesan']) }}</td>
                    <td class="p-2 text-right font-semibold">{{ $ang($b['terima']) }}
                        @if($b['terima_gr'] > 0 && $b['terima_pb'] > 0)
                            <div class="text-[10px] font-normal text-gray-500">GR {{ $ang($b['terima_gr']) }} + Penerimaan {{ $ang($b['terima_pb']) }}</div>
                        @endif
                    </td>
                    <td class="p-2 text-right {{ $b['sisa'] > 0 ? 'text-yellow-700 font-semibold' : 'text-gray-400' }}">{{ $b['sisa'] > 0 ? $ang($b['sisa']) : '-' }}
                        @if($b['tutup'] > 0)
                            <div class="text-[10px] font-normal text-blue-700">ditutup {{ $ang($b['tutup']) }}</div>
                        @endif
                    </td>
                    <td class="p-2 text-right {{ $b['lebih'] > 0 ? 'text-red-600 font-semibold' : 'text-gray-400' }}">{{ $b['lebih'] > 0 ? $ang($b['lebih']) : '-' }}</td>
                    <td class="p-2"><span class="{{ $b['kelas'] }} text-white text-xs px-2 py-1 rounded whitespace-nowrap">{{ $b['status'] }}</span></td>
                    <td class="p-2 text-right">Rp {{ $ang($item->subtotal) }}</td>
                </tr>

                @if($siap)
                <tr class="border-t bg-gray-50/60">
                    <td colspan="8" class="p-3">
                        {{-- Penerimaan yang sudah ditautkan --}}
                        <div class="text-xs font-semibold text-gray-600 mb-1">Penerimaan pada barang ini ({{ $b['tautan']->count() }})</div>
                        @if($b['tautan']->isEmpty())
                            <div class="text-xs text-gray-400 mb-2">Belum ada penerimaan yang ditautkan.</div>
                        @else
                            <table class="w-full text-xs mb-2">
                                @foreach($b['tautan'] as $t)
                                    <tr class="border-t border-gray-200 {{ $t->batal ? 'text-gray-400 line-through' : '' }}">
                                        <td class="py-1 pr-3 whitespace-nowrap">{{ $t->tanggal->format('d/m/Y') }}</td>
                                        <td class="py-1 pr-3 whitespace-nowrap">{{ $t->no_faktur ?: '-' }}</td>
                                        <td class="py-1 pr-3 text-right whitespace-nowrap">{{ $ang($t->jumlah) }}</td>
                                        <td class="py-1 pr-3">{{ $t->keterangan ?: '-' }}</td>
                                        <td class="py-1 text-right">
                                            @if($bolehKelola)
                                            <form method="POST" action="{{ route('po.lepas', [$po->id, $t->id]) }}" onsubmit="return confirm('Lepas tautan penerimaan ini dari PO?')">
                                                @csrf <button class="text-red-600 underline">Lepas</button>
                                            </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        @if($bolehKelola)
                        <div class="flex flex-wrap gap-4">
                            {{-- Tautkan penerimaan lain --}}
                            @if($b['kandidat']->isNotEmpty())
                            <details class="text-xs">
                                <summary class="cursor-pointer text-blue-700 underline">Tautkan penerimaan lain ({{ $b['kandidat']->count() }} belum ditautkan, label {{ $b['label'] }})</summary>
                                <form method="POST" action="{{ route('po.tautkan', $po->id) }}" class="mt-2 border rounded-lg p-2 bg-white max-h-64 overflow-auto">
                                    @csrf
                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                    @foreach($b['kandidat'] as $k)
                                        <label class="flex items-start gap-2 py-0.5">
                                            <input type="checkbox" name="ids[]" value="{{ $k->id }}" class="mt-0.5">
                                            <span>{{ $k->tanggal->format('d/m/Y') }} &middot; {{ $k->no_faktur ?: '-' }} &middot; <b>{{ $ang($k->jumlah) }}</b> &middot; {{ $k->keterangan ?: '-' }}</span>
                                        </label>
                                    @endforeach
                                    <button class="mt-2 bg-blue-600 text-white px-3 py-1 rounded-lg">Tautkan yang dicentang</button>
                                </form>
                            </details>
                            @endif

                            {{-- Tutup kurang / buka kembali --}}
                            @if($b['tutup'] > 0)
                                <form method="POST" action="{{ route('po.buka', $item->id) }}" class="text-xs">
                                    @csrf
                                    <span class="text-blue-700">Ditutup kurang {{ $ang($b['tutup']) }}: {{ $item->alasan_tutup }}</span>
                                    <button class="ml-2 text-red-600 underline">Buka kembali</button>
                                </form>
                            @elseif($b['sisa'] > 0 && $b['terima'] > 0)
                                <form method="POST" action="{{ route('po.tutup', $item->id) }}" class="flex flex-wrap items-center gap-2 text-xs">
                                    @csrf
                                    <input type="text" name="alasan" required maxlength="250" placeholder="Alasan, mis. supplier tidak sanggup kirim susulan" class="border rounded-lg px-2 py-1 w-72">
                                    <button class="bg-gray-700 text-white px-3 py-1 rounded-lg" onclick="return confirm('Tutup sisa {{ $ang($b['sisa']) }} sebagai kurang? Sisa itu dibatalkan.')">Tutup kurang ({{ $ang($b['sisa']) }})</button>
                                </form>
                            @endif
                        </div>
                        @endif

                        @if($b['lebih'] > 0)
                            <div class="mt-2 text-xs text-red-700">Kelebihan {{ $ang($b['lebih']) }} menunggu keputusan (Extra / Tambahan ditagih / Retur).</div>
                        @endif
                    </td>
                </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <h3 class="text-right mt-4 text-lg font-bold">
        Total: Rp {{ number_format($po->total) }}
    </h3>
    <a href="{{ route('po.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg">← Kembali</a>

</div>

@endsection
