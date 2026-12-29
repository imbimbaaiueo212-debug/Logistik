@extends('layouts.panel')

@section('title', $judul . ' - biMBA Logistik')

@push('styles')
<style>
    th, td { padding: 12px 8px; font-size: 0.85rem; }
    tr:hover { background-color: #f8fafc; }
</style>
@endpush

@section('content')
<div class="max-w-screen-2xl mx-auto px-6 py-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">{{ $judul }}</h1>
        <a href="{{ route('qc-outgoing.index') }}" class="bg-gray-600 text-white px-5 py-3 rounded-2xl hover:bg-gray-700">← Kembali</a>
    </div>

    @include('partials.alur-rumah-tabs', ['sumber' => $sumber, 'rute' => 'qc-outgoing.rumah'])

    <form method="GET" class="bg-white rounded-3xl shadow p-4 mb-5 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">No PL / Nama Unit</label>
            <input type="text" name="search" value="{{ request('search') }}" class="border border-gray-300 rounded-xl px-3 py-2 text-sm w-64" placeholder="Cari...">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Status QC</label>
            <select name="status_qc" class="border border-gray-300 rounded-xl px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach(['Pending','Lolos','Reject','Revisi'] as $st)
                    <option value="{{ $st }}" {{ request('status_qc') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Kategori</label>
            <select name="kategori" class="border border-gray-300 rounded-xl px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach(['Modul','Majalah','Kalender','Sertifikat'] as $kt)
                    <option value="{{ $kt }}" {{ request('kategori') === $kt ? 'selected' : '' }}>{{ $kt }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-xl text-sm font-semibold">Filter</button>
        <a href="{{ route('qc-outgoing.rumah', $sumber) }}" class="text-gray-500 hover:text-red-600 px-3 py-2 text-sm">Reset</a>
    </form>

    @if(session('success'))<div class="mb-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="mb-4 rounded-2xl bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 text-sm">{{ session('warning') }}</div>@endif
    @if($errors->any())<div class="mb-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">{{ $errors->first() }}</div>@endif

    <div class="bg-white rounded-3xl shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="text-left px-4 py-3">No</th>
                    <th class="text-left px-4 py-3">No PL</th>
                    <th class="text-left px-4 py-3">Tgl Turun PL</th>
                    <th class="text-left px-4 py-3">Nama Unit</th>
                    <th class="text-left px-4 py-3">Pengiriman</th>
                    <th class="text-left px-4 py-3">Kategori</th>
                    <th class="text-left px-4 py-3">Nama Barang</th>
                    <th class="text-left px-4 py-3">Tgl Bayar</th>
                    <th class="text-right px-4 py-3">Jumlah Bayar</th>
                    <th class="text-left px-4 py-3">Tgl Estimasi</th>
                    <th class="text-left px-4 py-3">Status QC</th>
                    <th class="text-left px-4 py-3">PIC QC</th>
                    <th class="text-left px-4 py-3">Kode QC</th>
                    <th class="text-left px-4 py-3">Keterangan</th>
                    <th class="text-center px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($data as $index => $item)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-center">{{ $data->firstItem() + $index }}</td>
                    <td class="px-4 py-3 font-medium">{{ $item->no_pl }}</td>
                    <td class="px-4 py-3">
                        {{ $item->tgl_turun_pl ? \Carbon\Carbon::parse($item->tgl_turun_pl)->format('d/m/Y') : '-' }}
                    </td>
                    <td class="px-4 py-3">{{ $item->nama_unit }}</td>
                    <td class="px-4 py-3">{{ $item->pengiriman }}</td>
                    <td class="px-4 py-3">{{ $item->kategori_order ?? '-' }}</td>
                    <td class="px-4 py-3 text-xs">{{ $item->nama_barang }}</td>
                    <td class="px-4 py-3">
                        {{ $item->tgl_bayar ? \Carbon\Carbon::parse($item->tgl_bayar)->format('d/m/Y') : '-' }}
                    </td>
                    <td class="px-4 py-3 text-right">
                        Rp {{ number_format($item->jumlah_bayar ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3">
                        {{ $item->tgl_estimasi ? \Carbon\Carbon::parse($item->tgl_estimasi)->format('d/m/Y') : '-' }}
                    </td>

                    <form method="POST" action="{{ route('qc-outgoing.rumah.store') }}">
                        @csrf

                        <input type="hidden" name="id" value="{{ $item->id }}">

                        {{-- STATUS QC --}}
                        <td class="px-4 py-3">
                            @if($item->status_qc == 'Lolos')
                                <span class="inline-block px-3 py-1 rounded-lg bg-green-100 text-green-700 text-sm font-medium">
                                    {{ $item->status_qc }}
                                </span>
                                <input type="hidden" name="status_qc" value="{{ $item->status_qc }}">
                            @else
                                <select name="status_qc"
                                        class="border border-gray-300 rounded-lg px-3 py-1 text-sm w-full">
                                    <option value="Pending" {{ $item->status_qc == 'Pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="Lolos" {{ $item->status_qc == 'Lolos' ? 'selected' : '' }}>Lolos</option>
                                    <option value="Reject" {{ $item->status_qc == 'Reject' ? 'selected' : '' }}>Reject</option>
                                    <option value="Revisi" {{ $item->status_qc == 'Revisi' ? 'selected' : '' }}>Revisi</option>
                                </select>
                            @endif
                        </td>

                        {{-- PIC QC --}}
                        <td class="px-4 py-3">
                            @if($item->pic_qc)
                                <span>{{ preg_replace('/^\d+\s*-\s*/', '', $item->pic_qc) }}</span>
                                <input type="hidden" name="pic_qc" value="{{ $item->pic_qc }}">
                            @else
                                <select name="pic_qc"
                                        class="border border-gray-300 rounded-lg px-3 py-1 text-sm w-full"
                                        required>
                                    <option value="">Pilih PIC</option>
                                    <option value="01 - Aep Saefudin">01 - Aep Saefudin</option>
                                    <option value="02 - Yusuf Supena">02 - Yusuf Supena</option>
                                    <option value="03 - Ramdhan Yusuf">03 - Ramdhan Yusuf</option>
                                    <option value="04 - Usman Agung Permana">04 - Usman Agung Permana</option>
                                </select>
                            @endif
                        </td>

                        {{-- KODE QC --}}
                        <td class="px-4 py-3">
                            @if($item->kode_qc)
                                <span>{{ $item->kode_qc }}</span>
                            @else
                                <span>-</span>
                            @endif
                        </td>

                        {{-- KETERANGAN --}}
                        <td class="px-4 py-3">
                            @if($item->status_qc == 'Lolos')
                                {{ $item->keterangan }}
                                <input type="hidden" name="keterangan" value="{{ $item->keterangan }}">
                            @else
                                <input type="text"
                                       name="keterangan"
                                       value="{{ $item->keterangan }}"
                                       class="border border-gray-300 rounded-lg px-3 py-1 text-sm w-full"
                                       placeholder="Keterangan QC">
                            @endif
                        </td>

                        {{-- AKSI --}}
                        <td class="px-4 py-3 text-center">
                            @if($item->status_qc == 'Lolos')
                                <span class="inline-flex items-center px-3 py-2 bg-green-100 text-green-700 rounded-lg text-sm font-semibold">
                                    ✓ Selesai
                                </span>
                            @else
                                <button type="submit"
                                        class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm font-medium">
                                    {{ $item->pic_qc ? 'Update QC' : 'Simpan QC' }}
                                </button>
                            @endif
                        </td>
                    </form>
                </tr>
                @empty
                <tr>
                    <td colspan="15" class="text-center py-10 text-gray-500">Belum ada data QC {{ \App\Modules\Order\Support\SumberAlur::label($sumber) }}. Data masuk setelah Persiapan berstatus Sudah.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($data instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="px-6 py-4 border-t flex justify-between items-center">
                <div class="text-sm text-gray-600">
                    Menampilkan {{ $data->firstItem() }} - {{ $data->lastItem() }} dari {{ $data->total() }} data
                </div>
                <div>{{ $data->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection