@extends('layouts.panel')

@section('title', ($judul ?? 'Picking List') . ' - biMBA AIUEO Logistik')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@700&display=swap" rel="stylesheet">
<style>
    table { border-collapse: collapse; }
    th, td { padding: 12px 8px; font-size: 0.85rem; }
    th { background-color: #f1f5f9; font-weight: 600; white-space: nowrap; }
    tr:hover { background-color: #f8fafc; }

    .status-success { background-color: #d1fae5; color: #065f46; padding: 4px 12px; border-radius: 9999px; font-size: 0.8rem; font-weight: 600; }
    .badge-green { background-color: #d1fae5; color: #065f46; padding: 2px 8px; border-radius: 9999px; font-size: 0.8rem; }
    .badge-red { background-color: #fee2e2; color: #b91c1c; padding: 2px 8px; border-radius: 9999px; font-size: 0.8rem; }
    .badge-yellow { background-color: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 9999px; font-size: 0.8rem; }
    .badge-black { background-color: #1f2937; color: #f3f4f6; padding: 2px 8px; border-radius: 9999px; font-size: 0.8rem; }

    .processed-row {
        opacity: 0.65;
        background-color: #f1f5f9 !important;
        color: #64748b;
    }

    /* Picking yang RA-nya belum di-print: tampil tapi terkunci */
    tr.ra-locked { background-color: #fffbeb; }
    tr.ra-locked:hover { background-color: #fef3c7; }
    tr.ra-locked select:disabled,
    tr.ra-locked input:disabled { cursor: not-allowed; opacity: .55; }
    .badge-lock {
        display: inline-flex; align-items: center; gap: 4px;
        background-color: #fef3c7; color: #92400e;
        padding: 2px 8px; border-radius: 9999px;
        font-size: 0.72rem; font-weight: 600; white-space: nowrap;
    }

    .pagination { display: flex; gap: 6px; }
    .pagination li a, .pagination li span {
        padding: 8px 14px;
        border-radius: 9999px;
        font-size: 0.9rem;
    }
    .pagination .active span {
        background-color: #4f46e5;
        color: white;
    }
</style>
@endpush

@section('content')
<div class="max-w-screen-2xl mx-auto px-0 sm:px-6 py-6">

    <!-- Header + Filter Kategori -->
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 mb-6">

        <div>
            <h1 class="text-3xl font-bold text-gray-800">{{ $judul }}</h1>
            <p class="text-gray-600">{{ $sub }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 bg-white rounded-3xl p-1 shadow border max-w-full">
            <a href="{{ route('picking.index') }}"
               class="bg-gray-600 text-white px-4 sm:px-5 py-2.5 sm:py-3 rounded-2xl font-semibold hover:bg-gray-700">
                Menu
            </a>
            <a href="{{ route($routeIndex, array_filter(['jenis' => $jenisAktif ?? null])) }}"
               class="px-4 sm:px-6 py-2.5 sm:py-3 rounded-3xl font-medium transition-all {{ !request('kategori') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-gray-100' }}">
                Semua
            </a>
            <a href="{{ route($routeIndex, array_filter(['jenis' => $jenisAktif ?? null, 'kategori' => 'Modul'])) }}"
               class="px-4 sm:px-6 py-2.5 sm:py-3 rounded-3xl font-medium transition-all {{ request('kategori') === 'Modul' ? 'bg-green-600 text-white shadow-sm' : 'hover:bg-gray-100' }}">
                Modul
            </a>
            <a href="{{ route($routeIndex, array_filter(['jenis' => $jenisAktif ?? null, 'kategori' => 'Majalah'])) }}"
               class="px-4 sm:px-6 py-2.5 sm:py-3 rounded-3xl font-medium transition-all {{ request('kategori') === 'Majalah' ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-gray-100' }}">
                Majalah
            </a>
            <a href="{{ route($routeIndex, array_filter(['jenis' => $jenisAktif ?? null, 'kategori' => 'Sertifikat'])) }}"
               class="px-4 sm:px-6 py-2.5 sm:py-3 rounded-3xl font-medium transition-all {{ request('kategori') === 'Sertifikat' ? 'bg-red-600 text-white shadow-sm' : 'hover:bg-gray-100' }}">
                Sertifikat
            </a>
        </div>
    </div>

    @include('picking::picking.partials.hold-banner')

    @if(!empty($linkLama))
    <p class="mb-3 text-sm text-gray-500">
        Ada data Persiapan lama {{ $jenisAktif }} dari sebelum tabelnya dipisah.
        <a href="{{ $linkLama }}" class="text-blue-600 underline">Lihat data lama</a>
    </p>
    @endif

    <!-- Filter -->
    @if(!empty($jenisTabs))
    <div class="flex flex-wrap items-center gap-2 mb-4">
        @foreach($jenisTabs as $kodeJenis => $tab)
            <a href="{{ route($routeIndex, array_filter(['jenis' => $kodeJenis, 'kategori' => request('kategori')])) }}"
               class="px-5 py-2.5 rounded-2xl font-semibold text-sm border transition-all {{ ($jenisAktif ?? null) === $kodeJenis ? $tab['aktif'] . ' shadow-sm' : 'bg-white hover:bg-gray-100 text-gray-700' }}">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
    @endif
    <div class="bg-white rounded-3xl shadow p-6 mb-6">
        <form method="GET" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                @if(!empty($jenisAktif))
                <input type="hidden" name="jenis" value="{{ $jenisAktif }}">
                @endif
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">No PL / ID Pesan</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       class="w-full border border-gray-300 rounded-xl px-4 py-2.5" placeholder="Cari No PL...">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Unit</label>
                <input type="text" name="nama_unit" value="{{ request('nama_unit') }}"
                       class="w-full border border-gray-300 rounded-xl px-4 py-2.5" placeholder="Nama Unit...">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}"
                       class="w-full border border-gray-300 rounded-xl px-4 py-2.5">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}"
                       class="w-full border border-gray-300 rounded-xl px-4 py-2.5">
            </div>
            <div class="flex items-end gap-3 pt-6 lg:col-span-2">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-xl hover:bg-blue-700 flex-1 inline-flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    Terapkan Filter
                </button>
                <a href="{{ route($routeIndex, array_filter(['jenis' => $jenisAktif ?? null])) }}" class="text-gray-500 hover:text-red-600 px-4 py-2.5">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Tabel -->
    <div class="bg-white rounded-3xl shadow overflow-x-auto">
        <table class="w-full text-sm" id="picking-table">
            <thead>
                <tr class="bg-gray-100 border-b-2 border-gray-300">
                    <th class="text-left px-4 py-3">No</th>
                    <th class="text-left px-4 py-3">ID Pesan</th>
                    <th class="text-left px-4 py-3">Nama Unit</th>
                    <th class="text-center px-4 py-3">Billing Last Name</th>
                    <th class="text-center px-4 py-3">Kategori</th>
                    <th class="text-left px-4 py-3">Payment Date</th>
                    <th class="text-center px-4 py-3">Waktu Estimasi</th>
                    <th class="text-center px-4 py-3">Distribusi</th>
                    @if($extraCols ?? false)
                    <th class="text-left px-4 py-3">Nama Stokis</th>
                    <th class="text-left px-4 py-3">Penyebut</th>
                    <th class="text-left px-4 py-3">Pengambil</th>
                    <th class="text-left px-4 py-3">Ket</th>
                    @endif
                    <th class="text-center px-4 py-3">Waktu Terima (RA, PL, dan PS)</th>

                    <!-- Kolom yang bisa di-toggle -->
                    <th class="extra-col text-center px-4 py-3 hidden">Status Persiapan</th>
                    <th class="extra-col text-center px-4 py-3 hidden">Tanggal Picking</th>
                    <th class="extra-col text-center px-4 py-3 hidden">PIC</th>

                    <th class="text-center px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($data as $index => $item)
                <tr class="hover:bg-gray-50 {{ (($item->ra_terkunci ?? false) || !empty($item->barang_belum_datang)) ? 'ra-locked' : '' }}"
                    data-id="{{ $item->id }}"
                    data-locked="{{ (($item->ra_terkunci ?? false) || !empty($item->barang_belum_datang)) ? 1 : 0 }}">
                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                    <td class="px-4 py-3">{{ $item->no_pl ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $item->nama_unit ?? '-' }}</td>
                    <td class="px-4 py-3 text-center">
                        {{ $item->billing_last_name ?? '-' }}
                        @if($item->billing_company)
                            <br><small class="text-gray-500">{{ $item->billing_company }}</small>
                        @endif
                    </td>
                    <td class="text-center text-sm">
                        @php
                            $kategoriProduk = collect($relItems ? ($item->{$relItems} ?? []) : [])
                                ->map(function ($pickingItem) {

                                    $sku = $pickingItem->product?->sku;
                                    $kategori = $pickingItem->product?->kategori;
                                    $namaBarang = $pickingItem->item_name;
                                    $label = $pickingItem->product?->label ?? '';

                                    $kategoriLower = strtolower($kategori ?? '');
                                    $namaBarangLower = strtolower($namaBarang ?? '');

                                    // ==============================
                                    // SERTIFIKAT
                                    // ==============================
                                    if (
                                        str_contains($kategoriLower, 'sertifikat') ||
                                        str_contains($namaBarangLower, 'sertifikat')
                                    ) {
                                        return $sku
                                            ? $sku . ' - ' . $kategori
                                            : $kategori;
                                    }

                                    // ==============================
                                    // MAJALAH
                                    // ==============================
                                    elseif (
                                        str_contains($kategoriLower, 'majalah') ||
                                        str_contains($namaBarangLower, 'majalah')
                                    ) {
                                        return $label
                                            ? $label . ' - ' . $kategori
                                            : $kategori;
                                    }

                                    // ==============================
                                    // NORMAL
                                    // ==============================
                                    else {
                                        return $kategori
                                            ?? $namaBarang
                                            ?? '-';
                                    }
                                })
                                ->filter()
                                ->unique()
                                ->implode(' | ');
                            @endphp

                            {{ $kategoriProduk ?: ($item->pesanan ?? '-') }}
                        </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($item->payment_date)
                            {{ \Carbon\Carbon::parse($item->payment_date)->format('d/m/Y') }}
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($item->waktu_estimasi_persiapan)
                            {{ \Carbon\Carbon::parse($item->waktu_estimasi_persiapan)->format('d/m/Y') }}
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>
                    <td class="text-center px-4 py-3">
                        {{ $item->ekspedisi ?? '-' }}
                        {{ $item->service_pengiriman ? '- ' . $item->service_pengiriman : '' }}
                    </td>
                    @if($extraCols ?? false)
                    <td class="px-4 py-3">{{ $item->nama_stokis ?: '-' }}</td>
                    <td class="px-4 py-3">{{ $item->penyebut ?: '-' }}</td>
                    <td class="px-4 py-3">{{ $item->pengambil ?: '-' }}</td>
                    <td class="px-4 py-3">{{ $item->ket ?: '-' }}</td>
                    @endif

                    <!-- Waktu Terima -->
                    <td class="waktu-terima px-4 py-3 text-center whitespace-nowrap">
                        @if($item->tgl_terima)
                            <span class="text-emerald-600 font-medium">{{ \Carbon\Carbon::parse($item->tgl_terima)->format('d/m/Y') }}</span>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>

                    <!-- STATUS PERSIAPAN -->
                    <td class="extra-col px-4 py-3 text-center {{ $item->tgl_terima ? '' : 'hidden' }}">
                        <select class="status-select border rounded-lg px-2 py-1 text-sm
                            @if($item->status_persiapan == 'Sudah') bg-green-100 text-green-700
                            @elseif($item->status_persiapan == 'Belum') bg-red-100 text-red-700
                            @endif"
                            data-id="{{ $item->id }}" {{ (($item->ra_terkunci ?? false) || !empty($item->barang_belum_datang)) ? 'disabled' : '' }}>

                            <option value="Belum" {{ $item->status_persiapan == 'Belum' || empty($item->status_persiapan) ? 'selected' : '' }}>Belum</option>
                            <option value="Sudah" {{ $item->status_persiapan == 'Sudah' ? 'selected' : '' }}>Sudah</option>
                        </select>
                    </td>

                    <!-- TANGGAL PICKING -->
                    <td class="extra-col px-4 py-3 text-center whitespace-nowrap {{ $item->tgl_terima ? '' : 'hidden' }}">
                        @if($item->tgl_picking)
                            {{ \Carbon\Carbon::parse($item->tgl_picking)->format('d/m/Y') }}
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>

                    <!-- PIC -->
                    <td class="extra-col px-4 py-3 text-center {{ $item->tgl_terima ? '' : 'hidden' }}">
                        <select class="pic-select border rounded-lg px-2 py-1 text-sm" data-id="{{ $item->id }}" {{ (($item->ra_terkunci ?? false) || !empty($item->barang_belum_datang)) ? 'disabled' : '' }}>
                            <option value="">-- Pilih --</option>
                            <option value="Asep" {{ $item->pic == 'Asep' ? 'selected' : '' }}>Asep</option>
                            <option value="Arif" {{ $item->pic == 'Arif' ? 'selected' : '' }}>Arif</option>
                            <option value="Rama" {{ $item->pic == 'Rama' ? 'selected' : '' }}>Rama</option>
                            <option value="Riky" {{ $item->pic == 'Riky' ? 'selected' : '' }}>Riky</option>
                        </select>
                    </td>

                    <td class="text-center px-4 py-3">
                        <div class="flex items-center justify-center gap-4 text-sm">
                            <label class="flex items-center gap-1 cursor-pointer" title="Checklist">
                                <input type="checkbox"
                                    class="w-4 h-4 accent-emerald-600 checklist-item"
                                    data-id="{{ $item->id }}"
                                    {{ $item->tgl_terima ? 'checked' : '' }}
                                    {{ (($item->ra_terkunci ?? false) || !empty($item->barang_belum_datang)) ? 'disabled' : '' }}>
                                <span class="text-emerald-600 text-xs font-medium">Cek</span>
                            </label>

                            @if($showEdit ?? false)
                            <a href="{{ route('picking.edit', $item->id) }}"
                               class="text-blue-600 hover:text-blue-800 transition-colors" title="Edit">
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 1 1 2.828 2.828l-.793.793-2.828-2.828.793-.793ZM11.379 5.793 3 14.172V17h2.828l8.38-8.379-2.83-2.828Z"/></svg>
                            </a>

                            <a href="#"
                               onclick="if(confirm('Hapus Picking ini?')) window.location.href='{{ route('picking.destroy', $item->id) }}'"
                               class="text-red-600 hover:text-red-800 transition-colors" title="Hapus">
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>
                            </a>
                            @endif
                        </div>
                        @include('picking::picking.partials.badge-hold')
                        @if($item->ra_terkunci ?? false)
                        <div class="mt-1.5">
                            <span class="badge-lock" title="Selesaikan print di Rekap Aktual terlebih dahulu">
                                <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd"/></svg>
                                Menunggu print RA
                            </span>
                        </div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ ($extraCols ?? false) ? 17 : 13 }}" class="text-center py-16 text-gray-500">
                        {{ $emptyText ?? 'Belum ada data.' }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($data instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <div class="px-6 py-4 bg-white border-t flex items-center justify-between">
            <div class="text-sm text-gray-700">
                Menampilkan <span class="font-medium">{{ $data->firstItem() }}</span>
                sampai <span class="font-medium">{{ $data->lastItem() }}</span>
                dari total <span class="font-medium">{{ $data->total() }}</span> data
            </div>
            <div>{{ $data->appends(request()->query())->links() }}</div>
        </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {

    function formatTanggalHariIni() {
        return new Date().toLocaleDateString('id-ID', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    }

    async function postData(url, data) {

        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (!response.ok || result.success === false) {
            throw new Error(result.message || 'Terjadi kesalahan.');
        }

        return result;
    }

    function updateHeaderVisibility() {
        const hasChecked = document.querySelectorAll('.checklist-item:checked').length > 0;

        document.querySelectorAll('th.extra-col').forEach(th => {
            th.classList.toggle('hidden', !hasChecked);
        });
    }

    function isRowCompleted(row) {

        const status =
            row.querySelector('.status-select')?.value ?? '';

        const pic =
            row.querySelector('.pic-select')?.value ?? '';

        return status === 'Sudah' && pic !== '';
    }

    function toggleRowControls(row) {

        const completed = isRowCompleted(row);

        // Terkunci sampai RA di-print di Rekap Aktual (tidak bisa dibuka dari sini)
        const locked = row.dataset.locked === '1';
        const nonaktif = completed || locked;

        row.querySelector('.checklist-item')?.toggleAttribute('disabled', nonaktif);
        row.querySelector('.status-select')?.toggleAttribute('disabled', nonaktif);
        row.querySelector('.pic-select')?.toggleAttribute('disabled', nonaktif);

        row.querySelectorAll('a').forEach(a => {

            if (
                a.href.includes('edit') ||
                a.getAttribute('onclick')
            ) {
                a.style.pointerEvents = nonaktif ? 'none' : 'auto';
                a.style.opacity = nonaktif ? '.4' : '1';
            }

        });

        row.classList.toggle('processed-row', completed);
    }

    // ===============================
    // CHECKLIST
    // ===============================

    document.querySelectorAll('.checklist-item').forEach(chk => {

        chk.addEventListener('change', async function () {

            const row = this.closest('tr');

            try {

                await postData(
                    '{{ route($routeChecklist) }}',
                    {
                        id: this.dataset.id,
                        checked: this.checked
                    }
                );

                row.querySelector('.waktu-terima').innerHTML =
                    this.checked
                        ? `<span class="text-emerald-600 font-medium">${formatTanggalHariIni()}</span>`
                        : `<span class="text-gray-400">-</span>`;

                row.querySelectorAll('.extra-col').forEach(col => {
                    col.classList.toggle('hidden', !this.checked);
                });

                updateHeaderVisibility();

            } catch (e) {

                this.checked = !this.checked;

                alert(e.message);

            }

        });

    });

    // ===============================
    // STATUS
    // ===============================

    document.querySelectorAll('.status-select').forEach(select => {

        select.addEventListener('change', async function () {

            const row = this.closest('tr');

            try {

                await postData(
                    '{{ route($routeStatus) }}',
                    {
                        id: this.dataset.id,
                        status_persiapan: this.value
                    }
                );

                this.classList.remove(
                    'bg-green-100',
                    'text-green-700',
                    'bg-red-100',
                    'text-red-700'
                );

                if (this.value === 'Sudah') {

                    this.classList.add(
                        'bg-green-100',
                        'text-green-700'
                    );

                    const tgl = row.querySelector('.tanggal-picking');

                    if (tgl) {

                        tgl.innerHTML =
                            `<span class="text-emerald-600 font-medium">${formatTanggalHariIni()}</span>`;

                    }

                } else {

                    this.classList.add(
                        'bg-red-100',
                        'text-red-700'
                    );

                }

                toggleRowControls(row);

            } catch (e) {

                alert(e.message);

                location.reload();

            }

        });

    });

    // ===============================
    // PIC
    // ===============================

    document.querySelectorAll('.pic-select').forEach(select => {

        select.addEventListener('change', async function () {

            const row = this.closest('tr');

            try {

                await postData(
                    '{{ route($routePic) }}',
                    {
                        id: this.dataset.id,
                        pic: this.value
                    }
                );

                toggleRowControls(row);

            } catch (e) {

                alert(e.message);

            }

        });

    });

    // ===============================
    // INITIAL
    // ===============================

    document.querySelectorAll('tr[data-id]').forEach(row => {
        toggleRowControls(row);
    });

    updateHeaderVisibility();

});
</script>
@endpush