@extends('layouts.panel')

@section('title', 'Update Item')

@section('content')
@php $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40'; @endphp
<div class="bg-white rounded-2xl shadow p-6">
    @if(session('success'))<div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{!! \App\Support\HtmlAman::bersih(session('success')) !!}</div>@endif
    @if(session('item_baru'))
        <div class="mb-4 p-3 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded flex items-center justify-between gap-3">
            <span>Item <b>{{ session('item_baru') }}</b> belum punya harga. Harga diisi lewat Quotation.</span>
            <a href="{{ route('penyesuaian-harga.index') }}" class="bg-yellow-500 text-white px-3 py-1 rounded whitespace-nowrap">Buka Quotation Beli</a>
        </div>
    @endif
    @if(session('error'))<div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ $errors->first() }}</div>@endif

    <div class="flex flex-wrap justify-between gap-3 mb-2 items-center">
        <div>
            <h3 class="text-xl font-semibold">Update Item</h3>
            <p class="text-sm text-gray-500">Hasil import dari supplier (MOQ, Ukuran, Halaman) masuk ke sini sebagai usulan dan baru berlaku setelah admin menekan ACC. Yang ditolak tidak mengubah data.</p>
        </div>
        <div class="flex gap-2 items-center">
            
        </div>
    </div>

{{-- MOQ (Minimum Order Quantity) dari supplier: tampil dan diedit di kolom MOQ pada daftar item; import dari file supplier di sini --}}
    <details open class="bg-gray-50 rounded-xl border border-gray-200 p-4 mb-4">
        <summary class="cursor-pointer text-sm font-medium text-gray-700">MOQ dari supplier (import / export)</summary>
        <div class="mt-3 flex flex-wrap items-end gap-3">
            <form action="{{ route('moq.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Supplier (bila file tidak punya kolom supplier)</label>
                    <select name="supplier_id" class="{{ $inp }}">
                        <option value="">Ikuti kolom supplier di file</option>
                        @foreach(\App\Modules\Master\Models\Supplier::orderBy('nama_supplier')->get(['id', 'kode_supplier', 'nama_supplier']) as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->kode_supplier }} - {{ $sup->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Tanggal Rilis</label>
                    <input type="date" name="tanggal_rilis" value="{{ old('tanggal_rilis', now()->toDateString()) }}" required class="{{ $inp }}">
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">File MOQ (.xlsx / .xls / .csv / .pdf)</label>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv,.pdf" required class="border p-1 rounded text-sm">
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Bukti (PDF/JPG/PNG, boleh kosong: file import jadi bukti)</label>
                    <input type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png" class="border p-1 rounded text-sm">
                </div>
                <button class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-xl text-sm" onclick="return confirm('Import file ini? Hasilnya menjadi usulan yang menunggu ACC di tabel bawah.')">Import MOQ</button>
            </form>
            <a href="{{ route('moq.template') }}" class="text-sm text-blue-700 underline py-2">Unduh template</a>
            <a href="{{ route('moq.export') }}" class="text-sm border border-green-600 text-green-700 px-4 py-2 rounded-xl hover:bg-green-50">Export MOQ</a>
        </div>
        <p class="text-[11px] text-gray-500 mt-2">Kolom file: <b>supplier</b> (kode atau nama), <b>label</b> (atau SKU), <b>moq</b>, <b>ukuran</b> dan <b>halaman</b> (boleh kosong; bila diisi ikut memperbarui item), <b>catatan</b> (boleh kosong). <b>PDF</b> juga bisa (tabel berisi teks): label produk dibaca dari tiap baris, MOQ dari kolom Minimum Order / MOQ, Ukuran dan Halaman dari kolom berjudul sama; pilih supplier di form bila nama supplier tidak tertulis di PDF. PDF hasil scan/foto tidak bisa dibaca. Setelah import, hasilnya tampil di tabel di bawah dan menunggu ACC.</p>
    </details>

    @php $admin = auth()->user()?->isAdmin(); @endphp
    @unless($tersedia)
        <div class="mb-4 p-3 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded text-sm">Tabel usulan Update Item belum ada. Jalankan SQL 45 di phpMyAdmin.</div>
    @endunless

    <div class="flex flex-wrap gap-2 my-4 items-center">
        @foreach(['menunggu' => 'Menunggu ACC', 'ditolak' => 'Ditolak', 'disetujui' => 'Disetujui'] as $k => $lb)
            <a href="{{ route('items.perbarui', ['status' => $k]) }}" class="px-4 py-2 rounded-xl text-sm border {{ $status === $k ? 'bg-[#162749] text-white border-[#162749]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">{{ $lb }} <span class="opacity-70">({{ $jumlah[$k] }})</span></a>
        @endforeach
        <a href="{{ route('items.perbarui', ['status' => 'semua']) }}" class="px-4 py-2 rounded-xl text-sm border {{ $status === 'semua' ? 'bg-[#162749] text-white border-[#162749]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">Semua</a>
        <span class="flex-1"></span>
        @if($admin && $jumlah['menunggu'] > 0)
            <form action="{{ route('items.perbarui.setujui-semua') }}" method="POST" onsubmit="return confirm('ACC semua {{ $jumlah['menunggu'] }} usulan yang menunggu?')">
                @csrf
                <button class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-xl text-sm">ACC Semua ({{ $jumlah['menunggu'] }})</button>
            </form>
        @endif
    </div>

    <form method="GET" class="flex flex-wrap gap-3 mb-4 items-end">
        <input type="hidden" name="status" value="{{ $status }}">
        <div>
            <label class="block text-sm font-medium mb-1">Cari (label / nama / SKU)</label>
            <input type="text" name="cari" value="{{ request('cari') }}" class="border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Tampilkan</label>
            <select name="per_page" class="border rounded px-3 py-2">
                @foreach([20, 50, 100, 250, 500] as $n)<option value="{{ $n }}" @selected($perPage == $n)>{{ $n }}</option>@endforeach
            </select>
        </div>
        <button class="bg-blue-500 text-white px-4 py-2 rounded">Filter</button>
        <a href="{{ route('items.perbarui', ['status' => $status]) }}" class="bg-gray-500 text-white px-4 py-2 rounded">Reset</a>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th class="p-2">No</th><th class="p-2">Label</th><th class="p-2">Nama Produk</th><th class="p-2">Tanggal Rilis</th><th class="p-2">Supplier</th>
                    <th class="p-2">Ukuran</th><th class="p-2 text-right">Halaman</th><th class="p-2 text-right">MOQ</th>
                    <th class="p-2">Bukti</th><th class="p-2">Status</th><th class="p-2">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
            @forelse($usulan as $i => $u)
                @php
                    $it = $itemMap[$u->product_id] ?? null;
                    $moqLama = $moqSekarang[$u->product_id][$u->supplier_id] ?? null;
                    $nilai = function ($baru, $lama, $fmt = null) use ($u) {
                        $b = $baru === null || $baru === '' ? null : ($fmt ? $fmt($baru) : $baru);
                        $l = $lama === null || $lama === '' || $lama === 0 ? null : ($fmt ? $fmt($lama) : $lama);
                        return [$b, $l];
                    };
                    $fmtN = fn ($v) => number_format((int) $v, 0, ',', '.');
                    [$ukB, $ukL] = $nilai($u->ukuran, $it?->ukuran);
                    [$hlB, $hlL] = $nilai($u->hal, (int) $it?->hal);
                    [$mqB, $mqL] = $nilai($u->moq, $moqLama, $fmtN);
                @endphp
                <tr class="hover:bg-gray-50 align-top">
                    <td class="p-2">{{ $usulan->firstItem() + $i }}</td>
                    <td class="p-2 font-semibold whitespace-nowrap">{{ $u->product?->label }}</td>
                    <td class="p-2">{{ $u->product?->name }}</td>
                    <td class="p-2 whitespace-nowrap">{{ $u->tanggalTampil()?->translatedFormat('j M Y') ?? '-' }}</td>
                    <td class="p-2 whitespace-nowrap">{{ $u->supplier?->kode_supplier }}</td>
                    @foreach([[$ukB, $ukL, ''], [$hlB, $hlL, ' text-right'], [$mqB, $mqL, ' text-right']] as [$b, $l, $cls])
                        <td class="p-2 whitespace-nowrap{{ $cls }}">
                            @if($u->status === 'disetujui' || $b === null)
                                {{ $b ?? ($l ?? '-') }}
                            @else
                                <span class="font-semibold {{ $b != $l ? 'text-orange-600' : '' }}">{{ $b }}</span>
                                @if($b != $l)<div class="text-[11px] text-gray-400">sekarang: {{ $l ?? '-' }}</div>@endif
                            @endif
                        </td>
                    @endforeach
                    <td class="p-2 whitespace-nowrap">
                        @if($u->bukti_path)<a href="{{ route('items.perbarui.bukti', $u->id) }}" target="_blank" class="text-blue-600 underline text-xs">Lihat bukti</a>
                        @else<span class="text-xs text-red-600">Belum ada bukti</span>@endif
                    </td>
                    <td class="p-2 whitespace-nowrap">
                        @if($u->status === 'menunggu')<span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded">Menunggu</span>
                        @elseif($u->status === 'ditolak')<span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded" title="{{ $u->alasan_tolak }}">Ditolak</span>@if($u->alasan_tolak)<div class="text-[11px] text-gray-500 max-w-[180px] whitespace-normal">{{ $u->alasan_tolak }}</div>@endif
                        @else<span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded">Disetujui</span>@endif
                    </td>
                    <td class="p-2 whitespace-nowrap">
                        @if($u->status === 'menunggu')
                            <a href="{{ route('items.perbarui.edit', $u->id) }}" class="text-blue-600 hover:underline text-xs mr-2">Edit</a>
                        @endif
                        @if($admin && $u->status === 'menunggu')
                            <form action="{{ route('items.perbarui.setujui', $u->id) }}" method="POST" class="inline">
                                @csrf
                                <button class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs">ACC</button>
                            </form>
                            <form action="{{ route('items.perbarui.tolak', $u->id) }}" method="POST" class="inline" onsubmit="var a = prompt('Alasan menolak (boleh kosong):'); if (a === null) { return false; } this.alasan.value = a; return true;">
                                @csrf
                                <input type="hidden" name="alasan" value="">
                                <button class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-xs ml-1">Tolak</button>
                            </form>
                        @elseif($admin && $u->status !== 'menunggu')
                            <form action="{{ route('items.perbarui.hapus', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus riwayat usulan ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline text-xs">Hapus</button>
                            </form>
                        @elseif($u->status !== 'menunggu')
                            <span class="text-xs text-gray-400">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" class="p-6 text-center text-gray-400">Belum ada usulan{{ $status !== 'semua' ? ' berstatus ' . $status : '' }}. Upload MOQ dari supplier lewat Import di atas; hasilnya muncul di sini untuk di-ACC.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-between items-center">
        <span class="text-sm text-gray-600">Menampilkan {{ $usulan->firstItem() ?? 0 }} - {{ $usulan->lastItem() ?? 0 }} dari {{ number_format($usulan->total(), 0, ',', '.') }} usulan</span>
        {{ $usulan->links() }}
    </div>
</div>
@endsection
