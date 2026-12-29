@extends('layouts.panel')

@section('title', 'Rekap Unit Aktif - Souvenir Kalender')

@section('content')
@php
    $label = \App\Modules\OrderManual\Http\Controllers\Modul\RekapUnitAktifController::LABEL_SOUVENIR;
    $warna = ['layak' => 'bg-emerald-50 text-emerald-700', 'blok' => 'bg-red-50 text-red-700', 'noakun' => 'bg-orange-50 text-orange-700', 'lama' => 'bg-amber-50 text-amber-700', 'belum' => 'bg-gray-100 text-gray-600'];
@endphp
<div class="max-w-7xl mx-auto">
    <div class="flex items-start justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-navy-950">Rekap Unit Aktif - YPAI &mdash; Souvenir Kalender</h1>
            <p class="text-sm text-navy-950/60 mt-1">Semua Unit Aktif di Unit Kemitraan (kelompok {{ $kelompok === 'SEMUA' ? 'YPAI + PUW1' : $kelompok }}) dengan akun biMBA Shop aktif dan bukan BLOK mendapat souvenir; unit yang tidak ada orderan tetap diberi dengan catatan. Pesanan terakhir {{ $mode === 'jkt' ? 'sudah dibayar, hanya Kode SKU JKT,' : ($mode === 'bayar' ? 'sudah dibayar (tanpa pesanan DLC, EBT, LG),' : '(semua, kecuali batal),') }} dalam {{ $bulan }} bulan dan vendor yang melayaninya.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ request()->fullUrlWithQuery(['cetak' => 1, 'unduh' => null, 'xlsx' => null, 'segarkan' => null]) }}" target="_blank"
               class="inline-flex items-center gap-2 bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Cetak / PDF</a>
            <a href="{{ request()->fullUrlWithQuery(['xlsx' => 1, 'unduh' => null, 'cetak' => null, 'segarkan' => null]) }}"
               class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Export Excel</a>
            <a href="{{ request()->fullUrlWithQuery(['unduh' => 1, 'xlsx' => null, 'cetak' => null, 'segarkan' => null]) }}"
               class="inline-flex items-center gap-2 bg-white border border-navy-950/15 text-navy-950 text-sm font-semibold px-5 py-2.5 rounded-xl">Unduh CSV</a>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-2 md:grid-cols-6 gap-3">
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Unit Aktif {{ $kelompok === 'SEMUA' ? '(YPAI + PUW1)' : $kelompok }}</div><div class="text-2xl font-semibold">{{ $ringkas['total'] }}</div></div>
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Daftar souvenir</div><div class="text-2xl font-semibold text-emerald-600">{{ $ringkas['dasar'] }}</div></div>
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Tidak pesan &gt; {{ $bulan }} bln</div><div class="text-2xl font-semibold text-amber-600">{{ $ringkas['lama'] }}</div></div>
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Belum pernah pesan</div><div class="text-2xl font-semibold text-gray-600">{{ $ringkas['belum'] }}</div></div>
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Akun Shop tidak aktif</div><div class="text-2xl font-semibold text-orange-600">{{ $ringkas['noakun'] }}</div></div>
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">BLOK di Shop</div><div class="text-2xl font-semibold text-red-600">{{ $ringkas['blok'] }}</div></div>
    </div>

    <form method="GET" class="mt-5 bg-white rounded-2xl shadow-card p-5">
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Nama Unit</label>
                <select name="q" class="js-s2 w-full" data-ph="Semua">
                    <option value="">Semua</option>
                    @foreach($opsi['nama'] as $o)<option value="{{ $o }}" @selected((string) $q === (string) $o)>{{ $o }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">No Cab</label>
                <select name="cab" class="js-s2 w-full" data-ph="Semua">
                    <option value="">Semua</option>
                    @foreach($opsi['cab'] as $o)<option value="{{ $o }}" @selected((string) $fCab === (string) $o)>{{ $o }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">NIM</label>
                <select name="nim" class="js-s2 w-full" data-ph="Semua">
                    <option value="">Semua</option>
                    @foreach($opsi['nim'] as $o)<option value="{{ $o }}" @selected((string) $fNim === (string) $o)>{{ $o }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Kelompok</label>
                <select name="kelompok" class="js-s2 w-full" data-ph="Kelompok" data-nosearch="1">
                    <option value="YPAI" @selected($kelompok === 'YPAI')>YPAI</option>
                    <option value="PUW1" @selected($kelompok === 'PUW1')>PUW1</option>
                    <option value="SEMUA" @selected($kelompok === 'SEMUA')>YPAI + PUW1</option>
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Pesanan terakhir dari</label><input type="date" name="tgl_dari" value="{{ $fDari }}" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white w-full"></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Pesanan terakhir sampai</label><input type="date" name="tgl_sampai" value="{{ $fSampai }}" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white w-full"></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">ID Pesan</label>
                <select name="id_pesan" class="js-s2 w-full" data-ph="Semua">
                    <option value="">Semua</option>
                    @foreach($opsi['id'] as $o)<option value="{{ $o }}" @selected((string) $fIdPesan === (string) $o)>{{ $o }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Vendor / Stokis</label>
                <select name="vendor" class="js-s2 w-full" data-ph="Semua">
                    <option value="">Semua</option>
                    @foreach($daftarVendor as $o)<option value="{{ $o }}" @selected((string) $vendor === (string) $o)>{{ $o }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Kode SKU</label>
                <select name="rumah" class="js-s2 w-full" data-ph="Semua">
                    <option value="">Semua</option>
                    @foreach($daftarRumah as $o)<option value="{{ $o }}" @selected((string) $fRumah === (string) $o)>{{ $o }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Role di Shop</label>
                <select name="role" class="js-s2 w-full" data-ph="Semua">
                    <option value="">Semua</option>
                    @foreach($opsi['role'] as $o)<option value="{{ $o }}" @selected((string) $fRole === (string) $o)>{{ $o }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Status souvenir</label>
                <select name="souvenir" class="js-s2 w-full" data-ph="Status" data-nosearch="1">
                    <option value="dasar" @selected($souv === 'dasar')>Daftar souvenir (aktif, bukan BLOK)</option>
                    <option value="layak" @selected($souv === 'layak')>Layak souvenir (ada pesanan {{ $bulan }} bln)</option>
                    <option value="semua" @selected($souv === 'semua')>Semua</option>
                    <option value="lama" @selected($souv === 'lama')>Tidak pesan &gt; batas</option>
                    <option value="belum" @selected($souv === 'belum')>Belum pernah pesan</option>
                    <option value="blok" @selected($souv === 'blok')>BLOK di Shop</option>
                    <option value="noakun" @selected($souv === 'noakun')>Akun Shop tidak aktif / tidak ditemukan</option>
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Total pesanan minimal</label>
                <select name="min_pesanan" class="js-s2 w-full" data-ph="Semua" data-nosearch="1">
                    <option value="">Semua</option>
                    @foreach([1, 2, 3, 5, 10, 20, 50] as $o)<option value="{{ $o }}" @selected((int) $fMin === $o)>&ge; {{ $o }}</option>@endforeach
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Pesanan yang dihitung</label>
                <select name="pesanan" class="js-s2 w-full" data-ph="Pesanan" data-nosearch="1">
                    <option value="bayar" @selected($mode === 'bayar')>Sudah dibayar (tanpa DLC, EBT, LG)</option>
                    <option value="jkt" @selected($mode === 'jkt')>Sudah dibayar, hanya Kode SKU JKT</option>
                    <option value="semua" @selected($mode === 'semua')>Semua (kecuali batal)</option>
                </select></div>
            <div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Batas pesanan terakhir</label>
                <select name="bulan" class="js-s2 w-full" data-ph="Bulan" data-nosearch="1">
                    @foreach([1, 2, 3, 4, 6, 9, 12] as $o)<option value="{{ $o }}" @selected((int) $bulan === $o)>{{ $o }} bulan</option>@endforeach
                </select></div>
        </div>
        <div class="mt-4 flex items-center gap-3 flex-wrap">
            <button type="submit" class="bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Terapkan</button>
            <a href="{{ route('order-manual-modul.rekap-unit-aktif') }}" class="text-sm text-navy-950/60 px-2 py-2.5">Reset</a>
            <a href="{{ route('order-manual-modul.rekap-unit-aktif', ['segarkan' => 1]) }}" class="text-sm text-navy-700 font-semibold px-2 py-2.5">Segarkan data</a>
            <span class="text-xs text-navy-950/50">Data per {{ $waktuData }}</span>
        </div>
    </form>

    <div class="mt-3 text-sm text-navy-950/70">Menampilkan <b>{{ count($baris) }}</b> unit.</div>

    <div class="mt-3 bg-white rounded-2xl shadow-card overflow-auto" style="max-height: calc(100vh - 150px);">
        <style>.ru-sticky thead th{position:sticky;top:0;z-index:10;background:#f9fafb;box-shadow:0 1px 0 #e5e7eb}</style>
        <table class="w-full text-sm ru-sticky">
            <thead>
                <tr class="text-left text-[11.5px] uppercase text-navy-950/60 bg-gray-50">
                    <th class="px-4 py-3">No</th>
                    <th class="px-4 py-3">Nama Unit</th>
                    <th class="px-4 py-3">No Cab</th>
                    <th class="px-4 py-3">NIM</th>
                    <th class="px-4 py-3">Kelompok</th>
                    <th class="px-4 py-3">Pesanan Terakhir</th>
                    <th class="px-4 py-3">ID Pesan</th>
                    <th class="px-4 py-3">Vendor / Stokis (Shop)</th>
                    <th class="px-4 py-3">Kode SKU</th>
                    <th class="px-4 py-3">Role di Shop</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-center">Total Pesanan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-navy-950/5">
                @forelse($baris as $i => $r)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-2.5 text-navy-950/50">{{ $i + 1 }}</td>
                        <td class="px-4 py-2.5 font-semibold text-navy-950">{{ $r['nama'] }}</td>
                        <td class="px-4 py-2.5">{{ $r['no_cab'] }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap">{{ $r['nim'] ?: '-' }}</td>
                        <td class="px-4 py-2.5">{{ $r['kelompok'] }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            @if($r['tgl'])
                                {{ \Carbon\Carbon::parse($r['tgl'])->format('d/m/Y') }}
                                <span class="text-xs text-navy-950/50">({{ $r['hari'] }} hari lalu)</span>
                            @else
                                <span class="text-navy-950/40">Belum ada</span>
                            @endif
                            @if(! empty($r['via']))<div class="text-[10px] text-amber-700">via unit sesama mitra: {{ $r['via'] }}</div>@endif
                        </td>
                        <td class="px-4 py-2.5">{{ $r['order_id'] ?: '-' }}</td>
                        <td class="px-4 py-2.5">{{ $r['vendor'] ?: '-' }}</td>
                        <td class="px-4 py-2.5">{{ $r['rumah'] ?: '-' }}</td>
                        <td class="px-4 py-2.5">{{ $r['role_shop'] ?: '-' }}</td>
                        <td class="px-4 py-2.5"><span class="inline-block text-[11px] font-semibold px-2 py-0.5 rounded-full whitespace-nowrap {{ $warna[$r['souv']] }}" @if($r['alasan_blok']) title="{{ $r['alasan_blok'] }}" @endif>{{ $label[$r['souv']] }}</span>@if($r['alasan_blok'])<div class="text-[10.5px] text-red-600 mt-0.5">{{ $r['alasan_blok'] }}</div>@endif</td>
                        <td class="px-4 py-2.5 text-center">{{ $r['jml'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="px-4 py-8 text-center text-navy-950/50">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { width: 100% !important; }
    .select2-container .select2-selection--single { height: 38px; border: 1px solid rgba(22,39,73,.15); border-radius: 0.75rem; background: #fff; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; font-size: 0.875rem; padding-left: 12px; padding-right: 40px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { pointer-events: none !important; }
    .select2-container--default .select2-selection--single .select2-selection__clear { position: relative; z-index: 5 !important; cursor: pointer; margin-right: 24px; font-size: 18px; color: #6b7280; }
    .select2-container--default .select2-selection--single .select2-selection__clear:hover { color: #dc2626; }
    .select2-dropdown { border-radius: 0.75rem !important; border: 1px solid #e5e7eb !important; overflow: hidden; font-size: 0.875rem; }
    .select2-container--default .select2-results__option--highlighted[aria-selected] { background: #162749; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    (function () {
        var $ = window.jQuery;
        if (!$ || !$.fn.select2) { return; }
        $('select.js-s2').each(function () {
            var el = $(this);
            el.select2({
                width: '100%',
                placeholder: el.data('ph') || 'Semua',
                allowClear: !el.data('nosearch'),
                minimumResultsForSearch: el.data('nosearch') ? Infinity : 0
            });
        });
        // Cadangan: klik di area tombol × selalu mengosongkan pilihan (walau tertutup panah / CSS lama masih ter-cache)
        $(document).on('mousedown', '.select2-container .select2-selection--single', function (e) {
            var c = $(this).find('.select2-selection__clear');
            if (!c.length) { return; }
            var r = c[0].getBoundingClientRect();
            if (e.clientX >= r.left - 6 && e.clientX <= r.right + 6 && e.clientY >= r.top - 6 && e.clientY <= r.bottom + 6) {
                e.preventDefault(); e.stopPropagation();
                var sel = $(this).closest('.select2-container').prev('select');
                sel.val('').trigger('change');
                sel.select2('close');
            }
        });
    })();
</script>
@endpush
