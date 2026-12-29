@extends('layouts.panel')

@section('title', 'Penerimaan dari PO')

@section('content')
@include('partials.page-header', [
    'title'     => 'Penerimaan dari PO',
    'subtitle'  => 'Pilih No PO, centang barang yang sudah sesuai, lalu isi No Faktur dan surat jalan dari supplier.',
    'back'      => route('penerimaan-barang.tahun'),
    'backLabel' => 'Kembali',
])

@include('partials.flash')

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
@endphp

@if($errors->any())
    <div class="mb-3 text-sm bg-red-50 border border-red-200 text-red-700 rounded-xl px-3 py-2">
        @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
@endif

{{-- 1. Pilih No PO --}}
<form method="GET" action="{{ route('penerimaan-barang.dari-po') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-end gap-3">
    <label class="flex flex-col text-xs font-medium text-gray-600">No PO
        <select name="po" onchange="this.form.submit()" class="{{ $inp }} min-w-[340px] mt-1">
            <option value="">-- Pilih PO --</option>
            <optgroup label="Belum selesai">
                @foreach($daftar->where('selesai', false) as $p)
                    <option value="{{ $p->id }}" @selected($po && $po->id === $p->id)>PO #{{ $p->id }} &middot; {{ $p->supplier->nama_supplier ?? $p->supplier->name ?? '-' }} &middot; {{ $p->status_teks }}</option>
                @endforeach
            </optgroup>
            <optgroup label="Selesai">
                @foreach($daftar->where('selesai', true) as $p)
                    <option value="{{ $p->id }}" @selected($po && $po->id === $p->id)>PO #{{ $p->id }} &middot; {{ $p->supplier->nama_supplier ?? $p->supplier->name ?? '-' }} &middot; {{ $p->status_teks }}</option>
                @endforeach
            </optgroup>
        </select>
    </label>
    <noscript><button class="bg-[#162749] text-white px-5 py-2 rounded-xl text-sm">Tampilkan</button></noscript>
</form>

@if($po)
@php
    $adaSisa = collect($rinci['baris'])->sum('sisa') > 0;
    $sudahTerima = collect($rinci['baris'])->sum('terima') > 0;
@endphp

<form method="POST" action="{{ route('penerimaan-barang.dari-po.simpan') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
    @csrf
    <input type="hidden" name="po_id" value="{{ $po->id }}">

    <div class="flex flex-wrap items-center gap-3 mb-3">
        <h3 class="text-lg font-bold text-[#162749]">PO #{{ $po->id }}</h3>
        <span class="{{ $rinci['status'][1] }} text-white text-xs px-3 py-1 rounded">{{ $rinci['status'][0] }}</span>
        <span class="text-sm text-gray-600">{{ $po->supplier->nama_supplier ?? $po->supplier->name ?? '-' }}</span>
        <a href="{{ route('po.show', $po->id) }}" class="text-sm text-blue-700 underline">Lihat Detail PO</a>
    </div>

    @if($sudahTerima && $adaSisa)
        <div class="mb-3 text-sm bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-xl px-3 py-2">
            PO ini <b>belum selesai</b>. Ini kiriman susulan: pakai No. Faktur dan surat jalan yang baru dari supplier.
        </div>
    @elseif(! $adaSisa)
        <div class="mb-3 text-sm bg-green-50 border border-green-200 text-green-800 rounded-xl px-3 py-2">
            Semua barang PO ini sudah diterima. Barang yang datang lagi dianggap <b>kelebihan</b> dan akan diajukan ke supplier.
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-4">
        <label class="flex flex-col text-xs font-medium text-gray-600">Tanggal terima <span class="text-red-600">*</span>
            <input type="date" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required class="{{ $inp }} mt-1">
        </label>
        <label class="flex flex-col text-xs font-medium text-gray-600">No. Faktur / nomor dari supplier <span class="text-red-600">*</span>
            <input type="text" name="no_faktur" value="{{ old('no_faktur') }}" required maxlength="60" class="{{ $inp }} mt-1">
        </label>
        <label class="flex flex-col text-xs font-medium text-gray-600">No. Surat Jalan
            <input type="text" name="no_surat_jalan" value="{{ old('no_surat_jalan') }}" maxlength="80" class="{{ $inp }} mt-1">
        </label>
        <label class="flex flex-col text-xs font-medium text-gray-600">Sumber
            <select name="sumber" class="{{ $inp }} mt-1">
                <option value="mba" @selected(old('sumber', $sumberAwal) === 'mba')>Penerimaan MBA</option>
                <option value="majalah" @selected(old('sumber', $sumberAwal) === 'majalah')>Penerimaan Majalah</option>
            </select>
        </label>
        <label class="flex flex-col text-xs font-medium text-gray-600 md:col-span-4">Keterangan (opsional)
            <input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="200" class="{{ $inp }} mt-1">
        </label>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm border border-gray-100">
            <thead class="bg-gray-50 text-gray-600 text-xs">
                <tr>
                    <th class="px-3 py-2 w-10"><input type="checkbox" id="semua" title="Centang semua yang masih ada sisa"></th>
                    <th class="px-3 py-2 text-left">Barang</th>
                    <th class="px-3 py-2 text-right">Dipesan</th>
                    <th class="px-3 py-2 text-right">Sudah diterima</th>
                    <th class="px-3 py-2 text-right">Sisa</th>
                    <th class="px-3 py-2 text-right">Diterima sekarang</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rinci['baris'] as $b)
                @php
                    $item = $b['item'];
                    $tanpaLabel = $b['label'] === '';
                    $awal = old('items.' . $item->id . '.jumlah', $b['sisa'] > 0 ? $b['sisa'] : '');
                    $dicentang = old('items.' . $item->id . '.pilih', ($b['sisa'] > 0 && ! $tanpaLabel) ? '1' : null);
                @endphp
                <tr class="border-t border-gray-100 baris" data-sisa="{{ $b['sisa'] }}">
                    <td class="px-3 py-2 text-center">
                        <input type="checkbox" class="pilih" name="items[{{ $item->id }}][pilih]" value="1" @checked($dicentang) @disabled($tanpaLabel)>
                    </td>
                    <td class="px-3 py-2">
                        <div class="font-medium">{{ $item->product->name ?? '-' }}</div>
                        <div class="text-xs text-gray-500">{{ $b['label'] ?: 'tanpa label' }}</div>
                        @if($tanpaLabel) <div class="text-xs text-red-600">Produk belum punya Label di Master Produk.</div> @endif
                    </td>
                    <td class="px-3 py-2 text-right">{{ $ang($b['pesan_total']) }}</td>
                    <td class="px-3 py-2 text-right">{{ $ang($b['terima']) }}</td>
                    <td class="px-3 py-2 text-right {{ $b['sisa'] > 0 ? 'text-yellow-700 font-semibold' : 'text-gray-400' }}">
                        {{ $b['sisa'] > 0 ? $ang($b['sisa']) : '-' }}
                        @if($b['tutup'] > 0) <div class="text-[10px] font-normal text-blue-700">ditutup {{ $ang($b['tutup']) }}</div> @endif
                    </td>
                    <td class="px-3 py-2 text-right">
                        <input type="number" min="0" step="1" name="items[{{ $item->id }}][jumlah]" value="{{ $awal }}" class="jumlah border border-gray-300 rounded-lg px-2 py-1 w-32 text-right" @disabled($tanpaLabel)>
                        <div class="lebih text-[11px] text-red-600 mt-0.5 hidden"></div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-3 text-xs text-gray-500">
        Yang kurang tetap menunggu di PO (status <b>Belum selesai</b>). Yang <b>lebih</b> dari pesanan tidak masuk PO: dicatat sebagai pengajuan ke supplier, dan penerimaan tanpa PO baru dibuat setelah supplier menyetujui.
    </div>

    <div class="mt-4 flex items-center gap-3">
        <button class="bg-[#E85D2A] text-white px-5 py-2.5 rounded-xl text-sm" onclick="return confirm('Simpan penerimaan ini?')">Simpan Penerimaan</button>
        <a href="{{ route('penerimaan-barang.tahun') }}" class="text-sm text-gray-500">Batal</a>
    </div>
</form>

<script>
(function () {
    var rows = document.querySelectorAll('tr.baris');
    function hitung(tr) {
        var sisa = parseInt(tr.dataset.sisa, 10) || 0;
        var pilih = tr.querySelector('.pilih');
        var jml = tr.querySelector('.jumlah');
        var info = tr.querySelector('.lebih');
        var v = parseInt(jml.value, 10) || 0;
        if (pilih && pilih.checked && v > sisa) {
            info.textContent = 'Lebih ' + (v - sisa).toLocaleString('id-ID') + ' diajukan ke supplier';
            info.classList.remove('hidden');
        } else {
            info.classList.add('hidden');
        }
    }
    rows.forEach(function (tr) {
        tr.querySelector('.jumlah').addEventListener('input', function () { hitung(tr); });
        var p = tr.querySelector('.pilih');
        if (p) { p.addEventListener('change', function () { hitung(tr); }); }
        hitung(tr);
    });
    var semua = document.getElementById('semua');
    if (semua) {
        semua.addEventListener('change', function () {
            rows.forEach(function (tr) {
                var p = tr.querySelector('.pilih');
                if (p && !p.disabled && (parseInt(tr.dataset.sisa, 10) || 0) > 0) { p.checked = semua.checked; }
                hitung(tr);
            });
        });
    }
})();
</script>
@endif
@endsection
