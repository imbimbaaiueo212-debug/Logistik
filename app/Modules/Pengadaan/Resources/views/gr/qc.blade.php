@extends('layouts.panel')

@section('title', 'Cek Pabrikasi')

@section('content')

<div class="p-6 bg-white rounded shadow">

    <h2 class="text-xl font-bold mb-4">
        Cek Pabrikasi - Stok Masuk #{{ $gr->id }}
    </h2>

    <p class="mb-2">
        Gudang: <b>{{ $gr->warehouse->name }}</b>
    </p>

    @if($alurBaru)
    <p class="mb-4 text-sm text-gray-600">
        Bagi jumlah barang yang lolos cek ke gudang tujuannya. Total semua kolom harus sama dengan jumlah datang.
        SKU mengikuti kode gudang (contoh: <b>SKU-KODE</b>) seperti tertulis di bawah nama gudang.
    </p>
    @else
    <p class="mb-4 text-sm text-gray-600">
        Data lama (sebelum alur Pabrikasi): yang OK masuk ke gudang {{ $gr->warehouse->name }}, yang Reject ke Gudang Reject.
    </p>
    @endif

    <div class="overflow-x-auto">
    <table class="w-full border text-sm">
        <thead>
            <tr class="bg-gray-100">
                <th class="p-2 text-left">Produk</th>
                <th>Total Datang</th>
                @if($alurBaru)
                    @foreach($gudangTujuan as $g)
                    <th class="px-2">{{ $g->name }}@if($g->jenisSku())<br><span class="text-xs font-normal">(-{{ $g->jenisSku() }})</span>@endif</th>
                    @endforeach
                @else
                    <th>OK</th>
                @endif
                <th>Reject</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            @foreach($gr->items as $item)
            @php $selesai = $item->qc_status === 'done'; @endphp
            <tr data-total="{{ $item->qty_received }}">
                <td class="p-2">
                    {{ $item->product->name }}
                    @if($item->product->sku)
                        <div class="text-xs text-gray-500">SKU {{ $item->product->sku }}</div>
                    @endif
                </td>

                <td class="text-center font-semibold">{{ $item->qty_received }}</td>

                @if($alurBaru)
                    @foreach($gudangTujuan as $g)
                    <td class="text-center">
                        <input type="number" min="0" data-f="tujuan" data-g="{{ $g->id }}"
                            class="border px-2 py-1 w-20 text-center qc-in"
                            value="{{ $selesai ? '' : 0 }}" {{ $selesai ? 'disabled' : '' }}>
                    </td>
                    @endforeach
                @else
                    <td class="text-center">
                        <input type="number" min="0" data-f="ok"
                            class="border px-2 py-1 w-20 text-center qc-in"
                            value="{{ $item->qty_ok }}" {{ $selesai ? 'disabled' : '' }}>
                    </td>
                @endif

                <td class="text-center">
                    <input type="number" min="0" data-f="reject"
                        class="border px-2 py-1 w-20 text-center qc-in"
                        value="{{ $selesai ? $item->qty_reject : 0 }}" {{ $selesai ? 'disabled' : '' }}>
                </td>

                <td class="text-center">
                    @if(!$selesai)
                    <button type="button"
                        class="btn-qc bg-blue-600 text-white px-3 py-1 rounded"
                        data-id="{{ $item->id }}">
                        Simpan
                    </button>
                    @else
                    <span class="text-green-600">Sudah Dicek</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>

</div>

@endsection

<script>
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.btn-qc').forEach(btn => {

        btn.addEventListener('click', function () {

            const id    = this.dataset.id;
            const row   = this.closest('tr');
            const total = parseInt(row.dataset.total);

            const isi = {};
            let jumlah = 0;
            row.querySelectorAll('.qc-in').forEach(inp => {
                const v = parseInt(inp.value || 0);
                if (inp.dataset.f === 'tujuan') {
                    isi.tujuan = isi.tujuan || {};
                    isi.tujuan[inp.dataset.g] = v;
                } else {
                    isi['qty_' + inp.dataset.f] = v;
                }
                jumlah += v;
            });

            if (jumlah !== total) {
                alert('Total semua kolom (' + jumlah + ') harus sama dengan jumlah datang (' + total + ')!');
                return;
            }

            this.disabled = true;

            fetch("{{ url('/gr/qc') }}/" + id, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify(isi)
            })
            .then(async res => {

                let data;
                try {
                    data = await res.json();
                } catch (e) {
                    alert('Response bukan JSON (kemungkinan error server)');
                    this.disabled = false;
                    return;
                }

                if (!res.ok) {
                    alert(data.error || data.message || 'Terjadi error');
                    this.disabled = false;
                    return;
                }

                alert('Cek pabrikasi berhasil');
                window.location.href = data.redirect;
            })
            .catch(err => {
                console.error(err);
                alert('Server error!');
                this.disabled = false;
            });
        });
    });
});
</script>
