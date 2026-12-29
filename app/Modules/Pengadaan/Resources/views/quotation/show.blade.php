@extends('layouts.panel')

@section('title', 'Detail Purchase Request')

@section('content')

<div class="bg-white p-6 rounded-2xl shadow">

   <div class="flex justify-between items-center mb-4">
    <h2 class="text-xl font-bold">
        Purchase Request {{ $quotation->number }}
    </h2>

    <a href="{{ route('quotation.index') }}"
       class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
        ← Back
    </a>
</div>

    <div class="mb-4">
            <p><strong>Supplier:</strong> {{ $quotation->suppliers->pluck('supplier.name')->join(', ') }}</p>
                <p><strong>Tanggal:</strong> {{ \Carbon\Carbon::parse($quotation->date)->format('d-m-Y') }}</p>
                    <p><strong>Status:</strong> {{ $quotation->status }}</p>
        @if($quotation->status === 'approved' && \Illuminate\Support\Facades\Schema::hasColumn('quotations', 'token'))
            <p><strong>Token:</strong> <span class="font-mono text-lg font-bold tracking-widest">{{ $quotation->pastikanToken() }}</span></p>
        @endif
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2">Produk</th>
                <th class="p-2">Qty</th>
                <th class="p-2">Harga</th>
                <th class="p-2">Subtotal</th>
            </tr>
        </thead>

        <tbody>
            @foreach($quotation->items as $i)
            <tr class="border-t text-center">
                <td>{{ $i->product->name }}</td>
                <td>{{ $i->qty }}</td>
                <td>{{ number_format($i->supplierItem->price ?? 0) }}</td>
                <td>
                    {{ number_format($i->qty * ($i->supplierItem->price ?? 0)) }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-4 text-right font-bold">
        Total: Rp {{ number_format($quotation->total, 0, ',', '.') }}
    </div>

    @php
        $poQ = \Illuminate\Support\Facades\Schema::hasColumn('purchase_orders', 'quotation_id')
            ? \App\Modules\Pengadaan\Models\PurchaseOrder::where('quotation_id', $quotation->id)->get()
            : collect();
    @endphp
    @if($poQ->isNotEmpty())
        <div class="mt-6 border-t pt-4">
            <h3 class="font-semibold mb-2">Pesanan (PO) dari Purchase Request ini</h3>
            @foreach($poQ as $po)
                @php [$stTeks, $stKelas] = app(\App\Modules\Pengadaan\Services\PoSelisih::class)->statusPo($po); @endphp
                <div class="my-1">
                    <a href="{{ route('po.show', $po->id) }}" class="text-blue-700 underline">PO #{{ $po->id }}</a>
                    <span class="{{ $stKelas }} text-white text-xs px-2 py-0.5 rounded">{{ $stTeks }}</span>
                    <span class="text-sm text-gray-500">&middot; Rp {{ number_format($po->total, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>
    @endif

</div>

@endsection