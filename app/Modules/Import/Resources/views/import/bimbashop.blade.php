@extends('layouts.panel')

@section('title', 'Data Order biMBA Shop')

@push('styles')
<style>
    /* ===== Tabel data ===== */
    .table-wrap { overflow: auto; max-height: 68vh; }
    .data-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        min-width: 4400px;
        font-size: 0.8125rem;
    }
    .data-table th,
    .data-table td {
        padding: 10px 12px;
        text-align: left;
        vertical-align: top;
        white-space: nowrap;
        border-bottom: 1px solid rgba(15, 27, 51, 0.06);
    }
    .data-table thead th {
        position: sticky;
        top: 0;
        z-index: 20;
        background: #F4F6FA;
        color: rgba(15, 27, 51, 0.6);
        font-weight: 600;
        font-size: 0.75rem;
        border-bottom: 1px solid rgba(15, 27, 51, 0.1);
    }
    .data-table tbody tr:hover td { background-color: #F7F9FC; }
    .data-table .ctr { text-align: center; }
    .data-table .num { text-align: right; font-variant-numeric: tabular-nums; }

    /* Teks panjang dipotong "...", isi lengkap muncul saat kursor diarahkan (atribut title) */
    .cell-clip { max-width: 220px; overflow: hidden; text-overflow: ellipsis; }

    /* Kolom pertama dan Aksi tetap terlihat saat tabel digeser ke samping */
    .data-table .sticky-l { position: sticky; left: 0; z-index: 10; background: #fff; }
    .data-table thead .sticky-l { z-index: 30; background: #F4F6FA; }
    .data-table .sticky-r { position: sticky; right: 0; z-index: 10; background: #fff; }
    .data-table thead .sticky-r { z-index: 30; background: #F4F6FA; }
    .data-table tbody tr:hover .sticky-l,
    .data-table tbody tr:hover .sticky-r { background-color: #F7F9FC; }

    /* Sembunyikan teks "Showing ..." bawaan pagination Laravel */
    .pager nav p { display: none; }
</style>
@endpush

@section('content')

    @php
        // Definisi kolom tabel: [judul, nama field, tipe]
        // Tipe: text, clip, tgl, rp, gr, qty, status, nama (gabungan first_name + last_name)
        $kolom = [
            ['Order ID', 'order_id'],
            ['Waktu Import', 'created_at', 'tgl'],
            ['Order Date', 'order_date', 'tgl'],
            ['Item SKU', 'item_sku'],
            ['Item Name', 'item_name', 'clip'],
            ['Item Price', 'item_price', 'rp'],
            ['Qty', 'item_qty', 'qty'],
            ['Status', 'status', 'status'],
            ['Order Total', 'order_total', 'rp'],
            ['Ship Total', 'ship_total', 'rp'],
            ['Berat', 'order_weight', 'gr'],
            ['Discount', 'discount_total', 'rp'],
            ['Refunded', 'refunded_total', 'rp'],
            ['Payment Method', 'payment_method'],
            ['Partial Pay Wallet ID', 'partial_pay_wallet_id'],
            ['Billing Name', 'billing', 'nama'],
            ['Billing Company', 'billing_company', 'clip'],
            ['Billing Address 1', 'billing_address_1', 'clip'],
            ['Billing Address 2', 'billing_address_2', 'clip'],
            ['Billing City', 'billing_city'],
            ['Billing State', 'billing_state'],
            ['Billing Postcode', 'billing_postcode'],
            ['Billing Country', 'billing_country'],
            ['Billing Phone', 'billing_phone'],
            ['Billing Email', 'billing_email', 'clip'],
            ['Shipping Name', 'shipping', 'nama'],
            ['Shipping Company', 'shipping_company', 'clip'],
            ['Shipping Address 1', 'shipping_address_1', 'clip'],
            ['Shipping Address 2', 'shipping_address_2', 'clip'],
            ['Shipping City', 'shipping_city'],
            ['Shipping State', 'shipping_state'],
            ['Shipping Postcode', 'shipping_postcode'],
            ['Shipping Country', 'shipping_country'],
            ['Shipping Phone', 'shipping_phone'],
            ['Shipping Method', 'shipping_method', 'clip'],
            ['Bank', 'bank'],
            ['Customer Roles', 'customer_roles'],
            ['Dokan Vendor', 'dokan_vendor_name', 'clip'],
        ];

        // Perataan kolom per tipe
        $rataTipe = ['rp' => 'num', 'gr' => 'num', 'qty' => 'ctr'];

        // Filter teks: [name, label, placeholder]
        $filterTeks = [
            ['order_id', 'Order ID', 'Cari Order ID'],
            ['item_sku', 'Item SKU', 'SKU'],
            ['item_name', 'Item Name', 'Nama item'],
            ['billing_name', 'Billing Name', 'Nama billing'],
        ];

        // Payment Method: dari data order (controller); nilai yang sedang dipilih tetap tampil walau tak ada lagi di data
        $optPayment = collect($paymentMethods ?? [])->mapWithKeys(fn ($m) => [$m => $m]);
        if (filled(request('payment_method')) && !$optPayment->has(request('payment_method'))) {
            $optPayment->put(request('payment_method'), request('payment_method'));
        }
        $optStatus  = ['completed' => 'Completed', 'processing' => 'Processing', 'on-hold' => 'On Hold', 'pending' => 'Pending'];
        $perPage    = (int) request('per_page', $bimbashopOrders->perPage());

        $inp = 'w-full bg-white border border-navy-950/10 rounded-xl px-3.5 py-2.5 text-sm placeholder:text-navy-950/35 focus:outline-none focus:border-navy-700';
        $lbl = 'block text-sm text-navy-950/60 mb-1.5';
    @endphp

    {{-- ============ JUDUL ============ --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl sm:text-[28px] leading-tight font-bold text-navy-950">Data Order (biMBA Shop)</h1>
            <p class="mt-1 text-sm text-navy-950/55">Import dan kelola data order dari biMBA Shop</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!--<a href="{{ route('import.index') }}"
               class="inline-flex items-center gap-2 bg-navy-800 hover:bg-navy-900 transition-colors text-white text-sm font-semibold px-5 py-2.5 rounded-xl">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Daftar Import
            </a>-->
            <button type="button"
                    onclick="document.getElementById('importForm').classList.toggle('hidden')"
                    class="inline-flex items-center gap-2 bg-rust-500 hover:bg-rust-600 transition-colors text-white text-sm font-semibold px-5 py-2.5 rounded-xl">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                Import Data Baru
            </button>
        </div>
    </div>

    {{-- ============ NOTIFIKASI ============ --}}
    @if (session('success'))
        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- ============ FORM IMPORT ============ --}}
    <div id="importForm" class="hidden mt-5 bg-white rounded-2xl shadow-card p-5 sm:p-6">
        <h2 class="text-base font-semibold text-navy-950">Upload file Excel / CSV</h2>

        <form id="formImportBimba" action="{{ route('import.bimbashop.store') }}" method="POST" enctype="multipart/form-data" class="mt-4">
            @csrf
            <div class="flex flex-col md:flex-row md:items-end gap-4">
                <div class="flex-1 min-w-0">
                    <label for="import_file" class="{{ $lbl }}">Pilih file (boleh lebih dari satu)</label>
                    <input id="import_file" type="file" name="import_file[]" multiple accept=".xlsx,.xls,.csv"
                           class="block w-full text-sm text-navy-950/60
                                  file:mr-4 file:py-2.5 file:px-5
                                  file:rounded-xl file:border-0
                                  file:text-sm file:font-semibold
                                  file:bg-navy-700/10 file:text-navy-700
                                  hover:file:bg-navy-700/20">
                    <div class="mt-3">
                        <label for="import_folder" class="{{ $lbl }}">Atau pilih satu folder (semua file xlsx / xls / csv di dalamnya ikut, termasuk subfolder)</label>
                        <input id="import_folder" type="file" webkitdirectory directory multiple
                               class="block w-full text-sm text-navy-950/60
                                      file:mr-4 file:py-2.5 file:px-5
                                      file:rounded-xl file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-navy-700/10 file:text-navy-700
                                      hover:file:bg-navy-700/20">
                        <p id="infoFolder" class="mt-1 text-xs text-navy-950/60"></p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="bg-navy-800 hover:bg-navy-900 transition-colors text-white text-sm font-semibold px-6 py-2.5 rounded-xl">
                        Upload dan import
                    </button>
                    <button type="button"
                            onclick="document.getElementById('importForm').classList.add('hidden')"
                            class="text-sm font-medium text-navy-950/60 hover:text-navy-950 px-4 py-2.5">
                        Batal
                    </button>
                </div>
            </div>
        </form>

        <div id="progresImport" class="hidden mt-4 rounded-xl border border-navy-700/15 bg-navy-700/5 p-4 text-sm text-navy-950">
            <div id="progresJudul" class="font-semibold"></div>
            <div class="mt-2 h-2 w-full rounded-full bg-navy-700/10 overflow-hidden"><div id="progresBar" class="h-2 bg-navy-700" style="width:0%"></div></div>
            <ul id="progresLog" class="mt-3 space-y-1 text-xs"></ul>
            <button type="button" id="progresSelesai" onclick="location.reload()" class="hidden mt-3 bg-navy-800 hover:bg-navy-900 text-white text-sm font-semibold px-5 py-2 rounded-xl">Selesai, muat ulang halaman</button>
        </div>

        <p class="mt-3 text-xs text-navy-950/45">Format yang didukung: .xlsx, .xls, .csv. Ukuran maksimal 10 MB per file, boleh ratusan file sekali upload (maksimal 1.000), diproses satu per satu. Tahan Ctrl / Shift untuk memilih banyak file.</p>
    </div>

    {{-- ============ FILTER ============ --}}
    <div class="mt-6 bg-white rounded-2xl shadow-card p-5 sm:p-6">
        <form method="GET" id="filterForm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4">

                @foreach ($filterTeks as [$nama, $label, $ph])
                    <div>
                        <label for="f_{{ $nama }}" class="{{ $lbl }}">{{ $label }}</label>
                        <input id="f_{{ $nama }}" type="text" name="{{ $nama }}" value="{{ request($nama) }}"
                               placeholder="{{ $ph }}" class="{{ $inp }}">
                    </div>
                @endforeach

                <div>
                    <label for="f_payment" class="{{ $lbl }}">Payment Method</label>
                    <select id="f_payment" name="payment_method" class="{{ $inp }}">
                        <option value="">Semua</option>
                        @foreach ($optPayment as $nilai => $teks)
                            <option value="{{ $nilai }}" {{ request('payment_method') == $nilai ? 'selected' : '' }}>{{ $teks }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="f_status" class="{{ $lbl }}">Status</label>
                    <select id="f_status" name="status" class="{{ $inp }}">
                        <option value="">Semua status</option>
                        @foreach ($optStatus as $nilai => $teks)
                            <option value="{{ $nilai }}" {{ request('status') == $nilai ? 'selected' : '' }}>{{ $teks }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="f_start" class="{{ $lbl }}">Dari tanggal</label>
                    <input id="f_start" type="date" name="start_date" value="{{ request('start_date') }}" class="{{ $inp }}">
                </div>

                <div>
                    <label for="f_end" class="{{ $lbl }}">Sampai tanggal</label>
                    <input id="f_end" type="date" name="end_date" value="{{ request('end_date') }}" class="{{ $inp }}">
                </div>

                <div>
                    <label for="f_per_page" class="{{ $lbl }}">Tampilkan</label>
                    <select id="f_per_page" name="per_page" onchange="this.form.submit()" class="{{ $inp }}">
                        @foreach ([5, 10, 25, 50, 100, 200, 500] as $opsi)
                            <option value="{{ $opsi }}" {{ $perPage === $opsi ? 'selected' : '' }}>{{ $opsi }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-5 flex items-center gap-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-navy-800 hover:bg-navy-900 transition-colors text-white text-sm font-semibold px-6 py-2.5 rounded-xl">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    Terapkan filter
                </button>
                <a href="{{ route('import.bimbashop') }}"
                   class="text-sm font-medium text-navy-950/60 hover:text-rust-600 px-3 py-2.5">
                    Reset
                </a>
                <span class="mx-1 h-6 w-px bg-navy-950/10"></span>
                <button type="submit" formaction="{{ route('import.bimbashop.export') }}" name="format" value="xlsx"
                        class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 transition-colors text-white text-sm font-semibold px-5 py-2.5 rounded-xl">
                    Export Excel
                </button>
                <button type="submit" formaction="{{ route('import.bimbashop.export') }}" name="format" value="pdf" formtarget="_blank"
                        class="inline-flex items-center gap-2 bg-rust-500 hover:bg-rust-600 transition-colors text-white text-sm font-semibold px-5 py-2.5 rounded-xl">
                    Export PDF
                </button>
            </div>
            <p class="mt-2 text-xs text-navy-950/50">Export memakai semua filter di atas, termasuk Dari tanggal dan Sampai tanggal (tanpa batas jumlah baris per halaman). PDF maksimal 3.000 baris; untuk data lebih banyak pakai Excel.</p>
        </form>
    </div>

    {{-- ============ TABEL ============ --}}
    <div class="mt-4 bg-white rounded-2xl shadow-card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        @foreach ($kolom as $i => $kol)
                            <th class="{{ $i === 0 ? 'sticky-l' : '' }} {{ $rataTipe[$kol[2] ?? 'text'] ?? '' }}">{{ $kol[0] }}</th>
                        @endforeach
                        <th class="ctr sticky-r">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bimbashopOrders as $order)
                        <tr>
                            @foreach ($kolom as $i => $kol)
                                @php
                                    $tipe = $kol[2] ?? 'text';

                                    if ($tipe === 'nama') {
                                        $val = trim(($order->{$kol[1] . '_first_name'} ?? '') . ' ' . ($order->{$kol[1] . '_last_name'} ?? ''));
                                    } else {
                                        $val = $order->{$kol[1]};
                                    }

                                    if ($tipe === 'tgl' && filled($val)) {
                                        $val = \Illuminate\Support\Carbon::parse($val)->format('d/m/Y H:i');
                                    } elseif ($tipe === 'rp') {
                                        $val = 'Rp ' . number_format($val ?? 0, 0, ',', '.');
                                    } elseif ($tipe === 'gr') {
                                        $val = number_format($val ?? 0, 0, ',', '.') . ' gr';
                                    } elseif ($tipe === 'qty') {
                                        $val = $val ?? 0;
                                    } elseif ($tipe === 'status' && blank($val)) {
                                        $val = 'Pending';
                                    }

                                    $tampil = filled($val) ? $val : '-';
                                    $rata   = $rataTipe[$tipe] ?? '';
                                @endphp

                                <td class="{{ $i === 0 ? 'sticky-l font-medium' : '' }} {{ $rata }} {{ $tipe === 'clip' ? 'cell-clip' : '' }}"
                                    @if ($tipe === 'clip') title="{{ $tampil }}" @endif>
                                    @if ($tipe === 'status')
                                        @php
                                            $st    = strtolower($tampil);
                                            $badge = $st === 'completed' ? 'bg-emerald-50 text-emerald-700'
                                                   : ($st === 'processing' ? 'bg-navy-700/10 text-navy-700' : 'bg-amber-50 text-amber-700');
                                        @endphp
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge }}">{{ $tampil }}</span>
                                    @else
                                        {{ $tampil }}
                                    @endif
                                </td>
                            @endforeach

                            {{-- Aksi --}}
                            <td class="ctr sticky-r">
                                <div class="inline-flex items-center gap-0.5">
                                    <a href="{{ route('import.bimbashop.edit', $order->id) }}" title="Edit" aria-label="Edit order"
                                       class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-navy-950/40 hover:text-amber-600 hover:bg-amber-50 transition-colors">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L19 9a2.1 2.1 0 0 0-3-3L5 17l-1 3Z"/><path d="m14.5 7.5 2 2"/></svg>
                                    </a>
                                    <form action="{{ route('import.bimbashop.destroy', $order->id) }}" method="POST"
                                          onsubmit="return confirm('Yakin hapus data ini? Data yang dihapus tidak bisa dikembalikan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus" aria-label="Hapus order"
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-navy-950/40 hover:text-red-600 hover:bg-red-50 transition-colors">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($kolom) + 1 }}" class="!text-center py-16 text-navy-950/50">
                                Tidak ada data yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ TOTAL QTY ============ --}}
    <div class="mt-4 bg-navy-900 text-white rounded-2xl px-6 py-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-wide text-white/60">Total Qty (sesuai filter, semua halaman, tanpa cancelled)</p>
            <p class="text-xs text-white/50 mt-0.5">{{ number_format($totalBaris, 0, ',', '.') }} baris item</p>
        </div>
        <div class="flex items-center gap-6">
            <div class="text-right">
                <p class="text-xs text-white/60">Qty halaman ini</p>
                <p class="text-lg font-semibold">{{ number_format($bimbashopOrders->getCollection()->reject(fn ($o) => str_contains(strtolower((string) $o->status), 'cancel'))->sum('item_qty'), 0, ',', '.') }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-white/60">Total Qty</p>
                <p class="text-2xl font-bold text-rust-500">{{ number_format($totalQty, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- ============ PAGINATION ============ --}}
    <div class="mt-5 flex flex-col lg:flex-row items-center justify-between gap-4">
        <p class="text-sm text-navy-950/60">
            Menampilkan
            <span class="font-semibold text-navy-950">{{ number_format($bimbashopOrders->firstItem() ?? 0, 0, ',', '.') }}</span>
            sampai
            <span class="font-semibold text-navy-950">{{ number_format($bimbashopOrders->lastItem() ?? 0, 0, ',', '.') }}</span>
            dari
            <span class="font-semibold text-navy-950">{{ number_format($bimbashopOrders->total(), 0, ',', '.') }}</span>
            data
        </p>
        <div class="pager max-w-full overflow-x-auto">
            {{ $bimbashopOrders->withQueryString()->onEachSide(1)->links('pagination::tailwind') }}
        </div>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('formImportBimba');
    if (!form || !window.fetch) { return; }

    var urlStore   = {!! json_encode(route('import.bimbashop.store')) !!};
    var urlSinkron = {!! json_encode(route('import.bimbashop.sinkron')) !!};
    var box = document.getElementById('progresImport');
    var judul = document.getElementById('progresJudul');
    var bar = document.getElementById('progresBar');
    var log = document.getElementById('progresLog');
    var tombolSelesai = document.getElementById('progresSelesai');

    function tambahLog(teks, warna) {
        var li = document.createElement('li');
        li.textContent = teks;
        li.style.color = warna || '';
        log.appendChild(li);
        return li;
    }

    // Kirim satu permintaan; coba ulang sekali bila server sibuk (502/503/504) atau koneksi putus
    async function kirim(url, formData, ulang) {
        try {
            var res = await fetch(url, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = null;
            try { data = await res.json(); } catch (e) { data = null; }
            if (!res.ok && [502, 503, 504].indexOf(res.status) !== -1 && ulang > 0) {
                await new Promise(function (r) { setTimeout(r, 4000); });
                return kirim(url, formData, ulang - 1);
            }
            return { status: res.status, data: data };
        } catch (e) {
            if (ulang > 0) {
                await new Promise(function (r) { setTimeout(r, 4000); });
                return kirim(url, formData, ulang - 1);
            }
            return { status: 0, data: null };
        }
    }

    // Gabungkan file pilihan biasa + isi folder; hanya xlsx/xls/csv, file sementara Excel (~$) diabaikan
    function pilihanFile() {
        var semua = [];
        ['import_file', 'import_folder'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el && el.files) { semua = semua.concat(Array.prototype.slice.call(el.files)); }
        });
        return semua.filter(function (f) {
            return /\.(xlsx|xls|csv)$/i.test(f.name) && f.name.indexOf('~$') !== 0;
        });
    }

    var folderEl = document.getElementById('import_folder');
    if (folderEl) {
        folderEl.addEventListener('change', function () {
            var n = Array.prototype.filter.call(folderEl.files || [], function (f) {
                return /\.(xlsx|xls|csv)$/i.test(f.name) && f.name.indexOf('~$') !== 0;
            }).length;
            document.getElementById('infoFolder').textContent = n + ' file xlsx / xls / csv ditemukan di folder ini.';
        });
    }

    form.addEventListener('submit', async function (ev) {
        var input = document.getElementById('import_file');
        var folder = document.getElementById('import_folder');
        ev.preventDefault();
        var files = pilihanFile();
        if (!files.length) { alert('Pilih file atau folder yang berisi file xlsx / xls / csv dulu.'); return; }

        if (files.length > 1000) { alert('Maksimal 1.000 file sekali upload.'); return; }

        files.sort(function (a, b) { return a.name.localeCompare(b.name, undefined, { numeric: true, sensitivity: 'base' }); });

        var token = form.querySelector('input[name="_token"]').value;
        var tombol = form.querySelector('button[type="submit"]');
        tombol.disabled = true;
        input.disabled = true;
        if (folder) { folder.disabled = true; }
        box.classList.remove('hidden');
        log.innerHTML = '';
        tombolSelesai.classList.add('hidden');
        bar.style.width = '0%';

        var ok = 0, gagal = 0;
        for (var i = 0; i < files.length; i++) {
            judul.textContent = 'Mengimport file ' + (i + 1) + ' dari ' + files.length + ': ' + files[i].name;
            var li = tambahLog('⏳ ' + files[i].name + ' ...');

            var fd = new FormData();
            fd.append('_token', token);
            fd.append('import_file[]', files[i]);
            var hasil = await kirim(urlStore, fd, 1);

            if (hasil.data && hasil.data.ok) {
                ok++;
                li.textContent = '✅ ' + (hasil.data.berhasil || []).join(', ');
                li.style.color = '#15803d';
            } else {
                gagal++;
                var pesan = '';
                if (hasil.data && hasil.data.gagal && hasil.data.gagal.length) { pesan = hasil.data.gagal.join(' | '); }
                else if (hasil.data && hasil.data.message) { pesan = hasil.data.message; }
                else { pesan = 'server tidak merespons dengan benar (kode ' + hasil.status + ')'; }
                li.textContent = '❌ ' + files[i].name + ' - ' + pesan;
                li.style.color = '#b91c1c';
            }
            bar.style.width = Math.round(((i + 1) / files.length) * 90) + '%';
        }

        if (ok > 0) {
            judul.textContent = 'Menyinkronkan status order ...';
            var li2 = tambahLog('⏳ Sinkron status Casdana dan pencocokan Manual ...');
            // Sinkron per langkah kecil (tiap permintaan singkat, tidak kena Request Timeout)
            var sinkOk = true, kodeErr = 0, pesanErr = '';
            var totalNaik = 0, totalBatal = 0, infoManual = '';
            var panggil = function (langkah, offset) {
                var f = new FormData();
                f.append('_token', token);
                f.append('langkah', langkah);
                f.append('offset', offset);
                return kirim(urlSinkron, f, 2);
            };
            var off = 0, r;
            while (sinkOk) {
                li2.textContent = '⏳ Sinkron status Casdana ... ' + off;
                r = await panggil('status', off);
                if (!(r.data && r.data.ok)) { sinkOk = false; kodeErr = r.status; pesanErr = (r.data && r.data.message) || ''; break; }
                totalNaik += r.data.diubah || 0;
                if (r.data.selesai) { break; }
                off = r.data.offset;
            }
            if (sinkOk) {
                li2.textContent = '⏳ Memeriksa order yang tidak dibayar 1x24 jam ...';
                r = await panggil('batal', 0);
                if (!(r.data && r.data.ok)) { sinkOk = false; kodeErr = r.status; pesanErr = (r.data && r.data.message) || ''; }
                else { totalBatal = r.data.dibatalkan || 0; }
            }
            off = 0;
            while (sinkOk) {
                li2.textContent = '⏳ Pencocokan Manual ... ' + off;
                r = await panggil('manual', off);
                if (!(r.data && r.data.ok)) { sinkOk = false; kodeErr = r.status; pesanErr = (r.data && r.data.message) || ''; break; }
                if (r.data.cocok !== undefined) { infoManual = ' Pencocokan Manual: ' + r.data.cocok + ' cocok, ' + r.data.menunggu + ' masih menunggu biMBA Shop.'; }
                if (r.data.selesai) { break; }
                off = r.data.offset;
            }
            if (sinkOk) {
                li2.textContent = '✅ Sinkron selesai. ' + totalNaik + ' baris order menjadi Processing' + (totalBatal ? ', ' + totalBatal + ' baris dibatalkan otomatis (belum dibayar 1x24 jam)' : '') + '.' + infoManual;
                li2.style.color = '#15803d';
            } else {
                li2.textContent = '⚠️ Sinkron berhenti (kode ' + kodeErr + (pesanErr ? ': ' + pesanErr : '') + '). Data sudah masuk; import ulang satu file kecil untuk melanjutkan sinkron.';
                li2.style.color = '#b45309';
            }
        }

        bar.style.width = '100%';
        judul.textContent = 'Selesai: ' + ok + ' file berhasil' + (gagal ? ', ' + gagal + ' file gagal' : '') + '.';
        tombolSelesai.classList.remove('hidden');
    });
})();
</script>
@endpush
