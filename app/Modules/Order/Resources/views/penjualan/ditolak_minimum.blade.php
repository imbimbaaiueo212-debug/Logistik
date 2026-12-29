@extends('layouts.panel')

@section('title', 'Order Ditolak Minimum')

@section('content')
<div class="max-w-5xl mx-auto">
    <h1 class="text-2xl font-semibold text-navy-950">Order ditolak: di bawah minimum order</h1>
    <p class="text-sm text-navy-950/60 mt-1">Order biMBA Shop yang tidak ikut Sync karena jumlah satu item kurang dari minimum order produknya (mis. Pic Card minimal 500). Order masuk otomatis pada Sync berikutnya bila sudah memenuhi minimum.</p>

    @if(! $ada)
        <div class="mt-5 bg-amber-50 text-amber-800 rounded-2xl p-5 text-sm">Tabel belum ada. Jalankan SQL 42 di phpMyAdmin dulu.</div>
    @else
        <form method="GET" class="mt-5 bg-white rounded-2xl shadow-card p-5 flex gap-3 items-end flex-wrap">
            <div><label class="block text-xs text-navy-950/60 mb-1">Cari ID pesanan / customer / SKU</label>
                <input name="cari" value="{{ request('cari') }}" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm"></div>
            <div><label class="block text-xs text-navy-950/60 mb-1">Rumah</label>
                <select name="sumber" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white">
                    <option value="">Semua</option>
                    @foreach($rumah as $k => $n)<option value="{{ $k }}" @selected(request('sumber') === $k)>{{ $n }}</option>@endforeach
                </select></div>
            <button class="bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Filter</button>
        </form>

        <div class="mt-5 bg-white rounded-2xl shadow-card overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs text-navy-950/60">
                    <tr><th class="px-4 py-3">ID pesanan</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Rumah</th><th class="px-4 py-3">Alasan</th><th class="px-4 py-3">Ditolak</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($baris as $r)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $r->id_pesan }}</td>
                        <td class="px-4 py-3">{{ $r->customer ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $rumah[$r->sumber] ?? $r->sumber }}</td>
                        <td class="px-4 py-3 text-red-700">{{ $r->alasan }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($r->ditolak_pada)->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-navy-950/50">Tidak ada order yang ditolak.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $baris->links() }}</div>
    @endif
</div>
@endsection
