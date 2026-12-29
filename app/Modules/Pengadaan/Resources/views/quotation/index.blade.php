@extends('layouts.panel')

@section('title', 'Purchase Request')

@section('content')

<div class="bg-white p-6 rounded-2xl shadow">

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ session('error') }}</div>
    @endif

    <div class="flex justify-between mb-4">
        <h2 class="text-xl font-bold">Purchase Request</h2>

        <a href="{{ route('quotation.create') }}"
           class="bg-blue-500 text-white px-4 py-2 rounded">
            + Buat Purchase Request
        </a>
    </div>

    <table class="w-full border" id="tabel-quotation">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2">No</th>
                <th class="p-2">Supplier</th>
                <th class="p-2">Tanggal</th>
                <th class="p-2">Items</th>
                <th class="p-2">Qty</th>
                <th class="p-2">Total</th>
                <th class="p-2">Status</th>
                <th class="p-2">Pesanan (PO)</th>
                <th class="p-2">Aksi</th>
            </tr>
        </thead>

        <tbody>
            @php
                $poPerQuot = \Illuminate\Support\Facades\Schema::hasColumn('purchase_orders', 'quotation_id')
                    ? \App\Modules\Pengadaan\Models\PurchaseOrder::whereIn('quotation_id', $quotations->pluck('id'))->get()->groupBy('quotation_id')
                    : collect();
            @endphp
            @forelse($quotations as $q)
            <tr class="border-t text-center">
                <td class="p-2 whitespace-nowrap">{{ $q->number ?: '#' . $q->id }}</td>
                <td>
                    {{ $q->suppliers->pluck('supplier.name')->join(', ') }}
                </td>
                <td>{{ \Carbon\Carbon::parse($q->date)->format('d-m-Y') }}</td>
                <td>
                    {{ $q->items->pluck('product.name')->filter()->join(', ') }}
                </td>
                <td>{{ $q->items->sum('qty') }}</td>
                <td>Rp {{ number_format($q->total, 0, ',', '.') }}</td>
                <td>
                    <span class="px-2 py-1 rounded text-white
                        {{ $q->status == 'draft' ? 'bg-gray-500' : '' }}
                        {{ $q->status == 'sent' ? 'bg-blue-500' : '' }}
                        {{ $q->status == 'approved' ? 'bg-green-500' : '' }}
                         {{ $q->status == 'rejected' ? 'bg-rose-700' : '' }}
                         {{ $q->status == 'created PO' ? 'bg-red-500' : '' }}">
                        {{ $q->status }}
                    </span>
                    @if($q->status === 'approved' && \Illuminate\Support\Facades\Schema::hasColumn('quotations', 'token'))
                        <div class="mt-1 text-xs text-gray-600 whitespace-nowrap">Token: <b class="font-mono tracking-widest">{{ $q->pastikanToken() }}</b></div>
                    @endif
                </td>
                <td>
                    @forelse(($poPerQuot[$q->id] ?? collect()) as $po)
                        @php [$stTeks, $stKelas] = app(\App\Modules\Pengadaan\Services\PoSelisih::class)->statusPo($po); @endphp
                        <div class="my-0.5">
                            <a href="{{ route('po.show', $po->id) }}" class="text-blue-700 underline text-sm">PO #{{ $po->id }}</a>
                            <span class="{{ $stKelas }} text-white text-xs px-2 py-0.5 rounded whitespace-nowrap">{{ $stTeks }}</span>
                        </div>
                    @empty
                        <span class="text-gray-400">-</span>
                    @endforelse
                </td>
                <td class="flex gap-2 justify-center flex-wrap">

    {{-- DETAIL --}}
    <a href="{{ route('quotation.show', $q->id) }}"
       class="bg-gray-500 text-white px-2 py-1 rounded text-sm">
        Detail
    </a>

    {{-- EDIT (hanya draft) --}}
    @if($q->status == 'draft')
    <a href="{{ route('quotation.edit', $q->id) }}"
       class="bg-blue-500 text-white px-2 py-1 rounded text-sm">
        Edit
    </a>
    @endif

    {{-- SUDAH DISETUJUI → PDF / EXCEL BERTANDA TANGAN --}}
    @if(in_array($q->status, ['approved', 'created PO'], true))
        <a href="{{ route('quotation.pdf', $q->id) }}" target="_blank"
           class="bg-red-600 text-white px-2 py-1 rounded text-sm">PDF</a>
        <a href="{{ route('quotation.excel', $q->id) }}"
           class="bg-emerald-600 text-white px-2 py-1 rounded text-sm">Excel</a>
    @endif

    {{-- DRAFT → KIRIM --}}
    @if($q->status == 'draft')
        <form method="POST" action="{{ route('quotation.send', $q->id) }}">
            @csrf
            <button class="bg-green-500 text-white px-2 py-1 rounded text-sm">
                Kirim
            </button>
        </form>
    @endif

    {{-- SENT → APPROVE / REJECT --}}
    @if($q->status == 'sent')
        <form method="POST" action="{{ route('quotation.approve', $q->id) }}">
            @csrf
            <button class="bg-emerald-600 text-white px-2 py-1 rounded text-sm">
                Approve
            </button>
        </form>

        <form method="POST" action="{{ route('quotation.reject', $q->id) }}">
            @csrf
            <button class="bg-red-500 text-white px-2 py-1 rounded text-sm">
                Reject
            </button>
        </form>
    @endif

    {{-- APPROVED → buat PO dengan No PR + token --}}
    @if($q->status == 'approved')
        <a href="{{ route('po.index', ['pr' => $q->id]) }}"
           class="bg-purple-600 text-white px-2 py-1 rounded text-sm">Buat PO</a>
    @endif

</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center p-4">Tidak ada data</td>
            </tr>
            @endforelse
        </tbody>
    </table>

</div>

@endsection

@push('scripts')
<script>
// Tabel Purchase Request menyegarkan diri tiap 8 detik, jadi keputusan dari email langsung terlihat tanpa muat ulang manual.
(function () {
    var tabel = document.getElementById('tabel-quotation');
    if (!tabel) return;
    var sedangMemuat = false;

    function segarkan() {
        if (document.hidden || sedangMemuat) return;
        // jangan ganggu kalau pengguna sedang menekan atau mengetik di tabel
        var aktif = document.activeElement;
        if (aktif && tabel.contains(aktif) && aktif !== document.body) return;

        sedangMemuat = true;
        fetch(window.location.pathname, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.ok ? r.text() : null; })
        .then(function (html) {
            if (!html) return;
            var baru = new DOMParser().parseFromString(html, 'text/html').getElementById('tabel-quotation');
            if (baru && baru.innerHTML.trim() !== tabel.innerHTML.trim()) {
                tabel.innerHTML = baru.innerHTML;
            }
        })
        .catch(function () {})
        .then(function () { sedangMemuat = false; });
    }

    setInterval(segarkan, 8000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) segarkan(); });
})();
</script>
@endpush
