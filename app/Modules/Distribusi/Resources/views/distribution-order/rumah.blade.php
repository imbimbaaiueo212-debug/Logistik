@extends('layouts.panel')

@section('title', $judul)

@push('styles')
<style>
    th, td { padding: 12px 8px; font-size: 0.875rem; }
</style>
@endpush

@section('content')
<div class="max-w-screen-2xl mx-auto px-6 py-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="bi bi-truck text-blue-600"></i>
            {{ $judul }}
        </h1>
        <a href="{{ route('distribution-order.index') }}"
           class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-3 rounded-2xl font-semibold transition">
            ← Kembali
        </a>
    </div>

    @include('partials.alur-rumah-tabs', ['sumber' => $sumber, 'rute' => 'distribution-order.rumah'])

    @if(session('success'))<div class="mb-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mb-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">{{ $errors->first() }}</div>@endif

    <!-- Filter -->
    <div class="bg-white rounded-3xl shadow p-6 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status_pengiriman" class="w-full border border-gray-300 rounded-2xl px-4 py-3 text-sm">
                    <option value="">Semua</option>
                    <option value="belum_pickup" {{ request('status_pengiriman') == 'belum_pickup' ? 'selected' : '' }}>Belum Pickup</option>
                    <option value="pickup" {{ request('status_pengiriman') == 'pickup' ? 'selected' : '' }}>Pickup</option>
                    <option value="transit" {{ request('status_pengiriman') == 'transit' ? 'selected' : '' }}>Transit</option>
                    <option value="hold" {{ request('status_pengiriman') == 'hold' ? 'selected' : '' }}>Hold</option>
                    <option value="retur" {{ request('status_pengiriman') == 'retur' ? 'selected' : '' }}>Retur</option>
                    <option value="delivered" {{ request('status_pengiriman') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="missing" {{ request('status_pengiriman') == 'missing' ? 'selected' : '' }}>Missing</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kirim</label>
                <select name="jenis_pengiriman" class="w-full border border-gray-300 rounded-2xl px-4 py-3 text-sm">
                    <option value="">Semua</option>
                    <option value="diambil_sendiri" {{ request('jenis_pengiriman') == 'diambil_sendiri' ? 'selected' : '' }}>Diambil Sendiri</option>
                    <option value="ekspedisi" {{ request('jenis_pengiriman') == 'ekspedisi' ? 'selected' : '' }}>Ekspedisi</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Ekspedisi</label>
                <input type="text" name="ekspedisi" value="{{ request('ekspedisi') }}"
                       class="w-full border border-gray-300 rounded-2xl px-4 py-3 text-sm" placeholder="JNE...">
            </div>
            <div class="md:col-span-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                <input type="text" name="search"
                       class="w-full border border-gray-300 rounded-2xl px-4 py-3 text-sm"
                       placeholder="No PL / Nama Unit / Nama Barang"
                       value="{{ request('search') }}">
            </div>
            <div class="md:col-span-3 flex items-end gap-3">
                <button type="submit"
                        class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-2xl transition">
                    Filter
                </button>
                <a href="{{ route('distribution-order.rumah', $sumber) }}"
                   class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-semibold py-3 rounded-2xl text-center transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-3xl shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="text-left px-4 py-3">No</th>
                    <th class="text-left px-4 py-3">No PL</th>
                    <th class="text-left px-4 py-3">Tgl PL</th>
                    <th class="text-left px-4 py-3">Unit</th>
                    <th class="text-left px-4 py-3">Barang</th>
                    <th class="text-left px-4 py-3">Jenis</th>
                    <th class="text-left px-4 py-3">Ekspedisi</th>
                    <th class="text-left px-4 py-3">Service</th>
                    <th class="text-left px-4 py-3">Berat</th>
                    <th class="text-left px-4 py-3">Berat Aktual</th>
                    <th class="text-left px-4 py-3">Koli</th>
                    <th class="text-left px-4 py-3">Tanggal Pickup</th>
                    <th class="text-left px-4 py-3">AWB</th>
                    <th class="text-left px-4 py-3">Status</th>
                    <th class="text-left px-4 py-3">Tgl Diterima</th>
                    <th class="text-left px-4 py-3">Penerima</th>
                    <th class="text-left px-4 py-3">Keterangan</th>
                    <th class="text-center px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($distributionOrders as $item)
                    @php $rowFormId = 'row-form-' . $item->id; @endphp
                    <tr class="transition duration-200 hover:bg-gray-50">
                        {{-- Form terpisah di luar <tr>, dihubungkan lewat atribut form="{{ $rowFormId }}" pada tiap input/tombol --}}
                        <td class="px-4 py-4 text-center font-semibold">{{ $distributionOrders->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-4 font-semibold">{{ $item->no_pl }}</td>
                        <td class="px-4 py-4">{{ $item->tgl_turun_pl?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-4 py-4">{{ $item->nama_unit ?? '-' }}</td>
                        <td class="px-4 py-4">{{ \Illuminate\Support\Str::limit($item->nama_barang ?? '', 50) }}</td>
                        <td class="px-4 py-4">
                            @if(($item->jenis_pengiriman ?? '') === 'diambil_sendiri')
                                <span class="inline-block bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-medium">Diambil</span>
                            @elseif(($item->jenis_pengiriman ?? '') === 'ekspedisi')
                                <span class="inline-block bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full text-xs font-medium">Dikirim</span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-3 py-4">
                            <input type="text" name="ekspedisi" form="{{ $rowFormId }}" value="{{ $item->ekspedisi }}"
                                   placeholder="JNE / TIKI / ..."
                                   class="w-32 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        </td>
                        <td class="px-3 py-4">
                            <input type="text" name="service" form="{{ $rowFormId }}" value="{{ $item->service }}"
                                   placeholder="REG / YES / ..."
                                   class="w-28 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        </td>
                        <td class="px-4 py-4 text-center whitespace-nowrap">
                            @if($item->berat !== null && $item->berat > 0)
                                {{ rtrim(rtrim(number_format($item->berat, 2, '.', ''), '0'), '.') }} g
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-center whitespace-nowrap">
                            @if($item->berat_aktual !== null && $item->berat_aktual > 0)
                                {{ rtrim(rtrim(number_format($item->berat_aktual, 2, '.', ''), '0'), '.') }} kg
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-3 py-4 text-center">
                            {{ $item->koli ?? '-' }}
                        </td>
                        <td class="px-3 py-4">
                            <input type="date" name="tgl_pickup" form="{{ $rowFormId }}"
                                   value="{{ $item->tgl_pickup ? $item->tgl_pickup->format('Y-m-d') : '' }}"
                                   class="w-36 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        </td>
                        <td class="px-3 py-4">
                            <input type="text" name="awb" form="{{ $rowFormId }}" value="{{ $item->awb ?? $item->no_resi }}"
                                   placeholder="No. Resi"
                                   class="w-44 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        </td>
                        <td class="px-3 py-4">
                            <select name="status_pengiriman" form="{{ $rowFormId }}"
                                    class="w-44 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                                <option value="belum_pickup" {{ $item->status_pengiriman == 'belum_pickup' ? 'selected' : '' }}>Belum Pickup</option>
                                <option value="pickup" {{ $item->status_pengiriman == 'pickup' ? 'selected' : '' }}>Pickup</option>
                                <option value="transit" {{ $item->status_pengiriman == 'transit' ? 'selected' : '' }}>Transit</option>
                                <option value="hold" {{ $item->status_pengiriman == 'hold' ? 'selected' : '' }}>Hold</option>
                                <option value="retur" {{ $item->status_pengiriman == 'retur' ? 'selected' : '' }}>Retur</option>
                                <option value="delivered" {{ $item->status_pengiriman == 'delivered' ? 'selected' : '' }}>Delivered</option>
                                <option value="missing" {{ $item->status_pengiriman == 'missing' ? 'selected' : '' }}>Missing</option>
                            </select>
                        </td>
                        <td class="px-3 py-4">
                            <input type="date" name="tgl_diterima" form="{{ $rowFormId }}"
                                   value="{{ $item->tgl_diterima ? $item->tgl_diterima->format('Y-m-d') : '' }}"
                                   class="w-36 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        </td>
                        <td class="px-3 py-4">
                            <input type="text" name="penerima" form="{{ $rowFormId }}" value="{{ $item->penerima ?? '' }}"
                                   placeholder="Nama penerima"
                                   class="w-48 border rounded-lg px-3 py-2 text-sm">
                        </td>
                        <td class="px-3 py-4">
                            <input type="text" name="keterangan" form="{{ $rowFormId }}" value="{{ $item->keterangan ?? '' }}"
                                   placeholder="Catatan"
                                   class="w-48 border rounded-lg px-3 py-2 text-sm">
                        </td>
                        <td class="px-4 py-4 text-center">
                            <button type="submit" form="{{ $rowFormId }}"
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                                Simpan
                            </button>
                        </td>
                    </tr>
                    {{-- Form kosong (tanpa isi visual) yang menampung submit baris ini --}}
                    <tr class="hidden">
                        <td colspan="18" class="p-0">
                            <form id="{{ $rowFormId }}" method="POST"
                                  action="{{ route('distribution-order.rumah.update', $item->id) }}">
                                @csrf
                                @method('PUT')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="18" class="text-center py-12 text-gray-400">
                            Belum ada data Ekspedisi {{ \App\Modules\Order\Support\SumberAlur::label($sumber) }}. Data masuk setelah Packing berstatus Selesai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($distributionOrders instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="px-6 py-4 border-t flex justify-between items-center">
                <div class="text-sm text-gray-600">
                    Menampilkan {{ $distributionOrders->firstItem() }} - {{ $distributionOrders->lastItem() }}
                    dari {{ $distributionOrders->total() }} data
                </div>
                <div>{{ $distributionOrders->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection