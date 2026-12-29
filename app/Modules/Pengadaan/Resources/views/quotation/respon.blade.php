@extends('layouts.panel')

@section('title', 'Purchase Request ' . $nomor)

@section('content')
<div class="max-w-2xl bg-white rounded-2xl shadow p-6">

    <h1 class="text-xl font-bold mb-1">Purchase Request {{ $nomor }}</h1>
    <p class="text-sm text-gray-600 mb-4">Supplier: <b>{{ $supplier }}</b> &middot; Tanggal: {{ $tanggal }}</p>

    <table class="w-full text-sm border mb-4">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Produk</th>
                <th class="p-2 text-right">Qty</th>
                <th class="p-2 text-right">Harga</th>
                <th class="p-2 text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
        @foreach($baris as $b)
            <tr class="border-t">
                <td class="p-2">{{ $b['produk'] }}</td>
                <td class="p-2 text-right">{{ number_format($b['qty'], 0, ',', '.') }}</td>
                <td class="p-2 text-right">{{ number_format($b['harga'], 0, ',', '.') }}</td>
                <td class="p-2 text-right">{{ number_format($b['subtotal'], 0, ',', '.') }}</td>
            </tr>
        @endforeach
            <tr class="border-t bg-gray-50 font-bold">
                <td class="p-2 text-right" colspan="3">Total</td>
                <td class="p-2 text-right">Rp {{ number_format($total, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @if($hasil === null && $status === 'sent' && $aksi === 'approve')
        <table class="w-full text-sm border mb-4">
            <thead class="bg-gray-100">
                <tr><th class="p-2 text-left">Supplier penerima PO</th><th class="p-2 text-left">Email</th></tr>
            </thead>
            <tbody>
                <tr class="border-t">
                    <td class="p-2">{{ $supplier }}</td>
                    <td class="p-2">
                        @if(!empty($emailSupplier))
                            {{ $emailSupplier }}
                        @else
                            <span class="text-amber-700">Belum diisi &mdash; PO tidak bisa dikirim otomatis</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    @endif

    @if($hasil === 'approve')
        <div class="rounded-xl bg-green-50 border border-green-200 text-green-800 p-4">
            <b>Purchase Request disetujui.</b>
            @if(!empty($poId))
                PO <b>#{{ $poId }}</b> sudah dibuat otomatis.
            @else
                PO belum berhasil dibuat otomatis{{ !empty($poError) ? ' (' . $poError . ')' : '' }}. Buat dari menu Purchase Request dengan tombol Convert PO.
            @endif
            Pemberitahuan sudah dikirim lewat email.
            @if(!empty($kirimSupplier))
                <div class="mt-2 {{ $kirimSupplier['status'] === 'terkirim' ? 'text-green-800' : 'text-amber-700' }}">
                    {{ $kirimSupplier['pesan'] }}
                </div>
            @endif
        </div>
    @elseif($hasil === 'reject')
        <div class="rounded-xl bg-red-50 border border-red-200 text-red-800 p-4">
            <b>Purchase Request ditolak.</b> Pemberitahuan sudah dikirim lewat email.
        </div>
    @elseif($status !== 'sent')
        <div class="rounded-xl bg-gray-50 border border-gray-200 text-gray-700 p-4">
            Purchase Request ini sudah diproses sebelumnya (status: <b>{{ $status }}</b>), jadi tidak bisa diputuskan lagi.
        </div>
    @else
        <form method="POST" action="{{ route('quotation.respon.simpan', ['id' => $id, 'aksi' => $aksi]) }}">
            @csrf
            <p class="mb-2 text-sm">
                Anda akan
                @if($aksi === 'approve') <b class="text-green-700">MENYETUJUI</b> @else <b class="text-red-700">MENOLAK</b> @endif
                Purchase Request ini.@if($aksi === 'approve') PO akan langsung dibuat dan dikirim ke email supplier.@endif
            </p>
            <label class="block text-sm text-gray-600 mb-1">Catatan (opsional)</label>
            <textarea name="catatan" rows="3" maxlength="500" class="w-full border rounded-lg p-2 text-sm mb-3"></textarea>
            <button class="px-5 py-2.5 rounded-xl text-white text-sm {{ $aksi === 'approve' ? 'bg-green-600' : 'bg-red-600' }}">
                Ya, {{ $aksi === 'approve' ? 'setujui' : 'tolak' }} Purchase Request
            </button>
        </form>
    @endif

</div>

@endsection
