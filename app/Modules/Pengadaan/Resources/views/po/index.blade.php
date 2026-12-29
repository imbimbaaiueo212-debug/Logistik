@extends('layouts.panel')

@section('title', 'Purchase Order')

@section('content')

<div class="bg-white p-6 rounded-2xl shadow">

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex justify-between mb-6">
        <h3 class="text-xl font-semibold">Purchase Order</h3>

        <a href="{{ route('po.create') }}" 
           class="bg-blue-500 text-white px-4 py-2 rounded-lg">
            + Buat PO
        </a>
    </div>

    @if(isset($prSiap))
        @include('pengadaan::po._dari_pr')
    @endif

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-3">ID</th>
                <th class="p-3">Supplier</th>
                <th class="p-3">Tanggal</th>
                <th class="p-3">Items</th>
                <th class="p-3">Qty</th>
                <th class="p-3">Total</th>
                <th class="p-3">Status</th>
                <th class="p-3">Aksi</th>
            </tr>
        </thead>

        <tbody>
            @forelse($pos as $po)
            <tr class="border-t text-center">
                <td class="p-3">#{{ $po->id }}</td>
                <td class="p-3">{{ $po->supplier->name ?? '-' }}</td>
                <td class="p-3">
                   {{ $po->created_at?->format('d/m/Y') }}
                </td>
                <td class="p-3">
                    {{ $po->items->pluck('product.name')->filter()->join(', ') }}
                </td>
                <td class="p-3">
                    {{ $po->items->sum('qty') }}
                </td>
                <td class="p-3">Rp {{ number_format($po->total) }}</td>
                <td>
                    @php [$stTeks, $stKelas] = app(\App\Modules\Pengadaan\Services\PoSelisih::class)->statusPo($po); @endphp
                    <span class="{{ $stKelas }} text-white px-3 py-1 rounded text-sm whitespace-nowrap">{{ $stTeks }}</span>
                </td>
                <td class="p-3">
                    @php $kunci = in_array($po->id, $terkunci ?? [], true); @endphp
                    @unless($kunci)
                    <a href="{{ route('po.edit', $po) }}"
                       class="bg-yellow-500 text-white px-3 py-1 rounded text-sm">
                        Edit
                    </a>
                    @endunless
                    <a href="{{ route('po.show', $po->id) }}"
                        class="bg-green-500 text-white px-3 py-1 rounded text-sm">
                        Detail
                    </a>
                    <a href="{{ route('po.pdf', $po->id) }}" target="_blank"
                        class="bg-red-600 text-white px-3 py-1 rounded text-sm">PDF</a>
                    <a href="{{ route('po.excel', $po->id) }}"
                        class="bg-emerald-600 text-white px-3 py-1 rounded text-sm">Excel</a>

                    @unless($kunci)
                    <form action="{{ route('po.destroy', $po) }}" method="POST"
                          class="inline" onsubmit="return confirm('Yakin hapus PO ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="bg-red-500 text-white px-3 py-1 rounded text-sm">
                            Hapus
                        </button>
                    </form>
                    @else
                        <div class="text-[11px] text-gray-400 mt-1">Terkunci: sudah ada penerimaan</div>
                    @endunless
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center p-4">
                    Belum ada data PO
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

</div>

@endsection