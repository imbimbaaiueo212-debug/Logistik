@extends('layouts.panel')

@section('title', 'Rekap Unit Aktif - Souvenir Kalender')

@section('content')
@php
    $label = \App\Modules\OrderManual\Http\Controllers\Modul\RekapUnitAktifController::LABEL_SOUVENIR;
    $warna = ['layak' => 'bg-emerald-50 text-emerald-700', 'blok' => 'bg-red-50 text-red-700', 'noakun' => 'bg-orange-50 text-orange-700', 'lama' => 'bg-amber-50 text-amber-700', 'belum' => 'bg-gray-100 text-gray-600'];
@endphp
@php
    $polos = ($souv === 'dasar');
@endphp
<div class="max-w-7xl mx-auto">
    <div class="flex items-start justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-navy-950">Rekap Unit Aktif - YPAI &mdash; Souvenir Kalender</h1>
            <p class="text-sm text-navy-950/60 mt-1">Dari Unit + User Matching: Jenis Unit (MK, MK Rinda, MKU, MM, MMU, Unit Aktif, kosong), Status Pengelolaan Unit Aktif, Mitra Pengelolaan YPAI, Status Operasional Active, akun Shop berrole ua/pua dan bukan ua_block. Pesanan terakhir {{ $mode === 'jkt' ? 'sudah dibayar, hanya Kode SKU JKT,' : ($mode === 'bayar' ? 'sudah dibayar (tanpa pesanan DLC, EBT, LG),' : '(semua, kecuali batal),') }} dalam {{ $bulan }} bulan dan vendor yang melayaninya.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ request()->fullUrlWithQuery(['cetak' => 1, 'unduh' => null, 'xlsx' => null, 'segarkan' => null]) }}" target="_blank"
               class="inline-flex items-center gap-2 bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Cetak / PDF</a>
            <a href="{{ request()->fullUrlWithQuery(['xlsx' => 1, 'unduh' => null, 'cetak' => null, 'segarkan' => null]) }}"
               class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Export Excel</a>
            <a href="{{ request()->fullUrlWithQuery(['xlsx_souvenir' => 1, 'xlsx' => null, 'unduh' => null, 'cetak' => null, 'segarkan' => null]) }}"
               class="inline-flex items-center gap-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl" title="3 sheet: Stokis / Tidak Ada Order / Stokis Jakarta (mengikuti contoh Excel)">Export Excel Souvenir</a>
            <a href="{{ request()->fullUrlWithQuery(['unduh' => 1, 'xlsx' => null, 'cetak' => null, 'segarkan' => null]) }}"
               class="inline-flex items-center gap-2 bg-white border border-navy-950/15 text-navy-950 text-sm font-semibold px-5 py-2.5 rounded-xl">Unduh CSV</a>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-2 md:grid-cols-6 gap-3">
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Unit Aktif {{ $kelompok === 'SEMUA' ? '(YPAI + PUA)' : $kelompok }}</div><div class="text-2xl font-semibold">{{ $ringkas['total'] }}</div></div>
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Daftar souvenir (tanpa ua_block, tanpa order lama)</div><div class="text-2xl font-semibold text-emerald-600">{{ $ringkas['dasar'] }}</div></div>
        @unless($polos)
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Tidak pesan &gt; {{ $bulan }} bln</div><div class="text-2xl font-semibold text-amber-600">{{ $ringkas['lama'] }}</div></div>
        @endunless
        @unless($polos)
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Belum pernah pesan</div><div class="text-2xl font-semibold text-gray-600">{{ $ringkas['belum'] }}</div></div>
        @endunless
        @unless($polos)
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Akun Shop tidak aktif</div><div class="text-2xl font-semibold text-orange-600">{{ $ringkas['noakun'] }}</div></div>
        @endunless
        <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Role ua_block (tidak dipanggil)</div><div class="text-2xl font-semibold text-red-600">{{ $ringkas['uablock'] }}</div></div>
    </div>

    <div class="mt-5 bg-white rounded-2xl shadow-card p-4">
        <div class="text-sm font-semibold text-navy-950">Asal angka: {{ array_sum(array_column($pecah, 'total')) }} unit (Jenis Unit MK/MK Rinda/MKU/MM/MMU/Unit Aktif/kosong + Status Pengelolaan Unit Aktif + Mitra YPAI + Status Operasional Active) &minus; role ua_block ({{ $ringkas['uablock'] }}) &minus; akun Shop tanpa role ua/pua ({{ $ringkas['tanpaua'] }}) &minus; hanya order Stokis Jakarta tetapi terakhir sebelum batas ({{ $ringkas['terlewat'] }}) = {{ $ringkas['dasar'] }} unit di daftar souvenir</div>
        <table class="mt-3 text-sm">
            <thead><tr class="text-left text-[11.5px] uppercase text-navy-950/60"><th class="pr-8 py-1">Jenis Unit</th><th class="pr-8 py-1 text-right">Total</th><th class="pr-8 py-1 text-right">Role ua_block</th><th class="pr-8 py-1 text-right">Tanpa role ua/pua</th><th class="pr-8 py-1 text-right">Order lama (tidak masuk)</th><th class="py-1 text-right">Daftar souvenir</th></tr></thead>
            <tbody>
            @foreach($pecah as $jn => $p)
                <tr class="border-t border-navy-950/5"><td class="pr-8 py-1"><a class="text-navy-700 font-semibold" href="{{ request()->fullUrlWithQuery(['jenis' => $jn]) }}">{{ $jn === '-' ? '(kosong)' : $jn }}</a></td><td class="pr-8 py-1 text-right">{{ $p['total'] }}</td><td class="pr-8 py-1 text-right text-red-600">{{ $p['uablock'] }}</td><td class="pr-8 py-1 text-right text-orange-600">{{ $p['noakun'] }}</td><td class="pr-8 py-1 text-right text-orange-600">{{ $p['terlewat'] }}</td><td class="py-1 text-right font-semibold">{{ $p['dasar'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4 text-sm font-semibold text-navy-950">Daftar dasar dibelah menurut pesanan (sudah dibayar, tanpa DLC/EBT/LG). Stokis selain Jakarta: kapan pun. Stokis Jakarta: {{ $bulan }} bulan terakhir (sejak {{ \Carbon\Carbon::now()->subMonths($bulan)->startOfMonth()->format("d/m/Y") }})</div>
        <table class="mt-2 text-sm">
            <tbody>
                <tr class="border-t border-navy-950/5"><td class="pr-8 py-1"><a class="text-navy-700 font-semibold" href="{{ request()->fullUrlWithQuery(['souvenir' => 'stokis']) }}">Order ke stokis (selain Jakarta)</a></td><td class="py-1 text-right font-semibold">{{ $pecahGrup['stokis'] }}</td></tr>
                <tr class="border-t border-navy-950/5"><td class="pr-8 py-1"><a class="text-navy-700 font-semibold" href="{{ request()->fullUrlWithQuery(['souvenir' => 'jakarta']) }}">Hanya order ke Stokis Jakarta</a></td><td class="py-1 text-right font-semibold">{{ $pecahGrup['jakarta'] }}</td></tr>
                <tr class="border-t border-navy-950/5"><td class="pr-8 py-1"><a class="text-navy-700 font-semibold" href="{{ request()->fullUrlWithQuery(['souvenir' => 'tanpa']) }}">Belum pernah order sama sekali</a></td><td class="py-1 text-right font-semibold">{{ $pecahGrup['tanpa'] }}</td></tr>
                <tr class="border-t border-navy-950/5"><td class="pr-8 py-1"><a class="text-navy-700 font-semibold" href="{{ request()->fullUrlWithQuery(['souvenir' => 'terlewat']) }}">Hanya order ke Stokis Jakarta, terakhir sebelum batas (tidak masuk mana-mana)</a></td><td class="py-1 text-right font-semibold">{{ $pecahGrup['terlewat'] }}</td></tr>
                <tr class="border-t border-navy-950/10"><td class="pr-8 py-1">Jumlah daftar souvenir (tidak termasuk order lama)</td><td class="py-1 text-right font-semibold">{{ $pecahGrup['stokis'] + $pecahGrup['jakarta'] + $pecahGrup['tanpa'] }}</td></tr>
            </tbody>
        </table>
        <div class="mt-4 text-sm font-semibold text-navy-950">Unit yang order ke tiap stokis ({{ $bulan }} bulan terakhir, daftar dasar; satu unit bisa order ke lebih dari satu stokis)</div>
        <table class="mt-2 text-sm">
            <thead><tr class="text-left text-[11.5px] uppercase text-navy-950/60"><th class="pr-6 py-1">Stokis</th><th class="pr-6 py-1">Kode SKU</th><th class="pr-6 py-1">Status</th><th class="py-1 text-right">Jumlah unit</th></tr></thead>
            <tbody>
            @foreach($perStokis as $kd => $ps)
                <tr class="border-t border-navy-950/5 {{ $fStokis === $kd ? 'bg-amber-50' : '' }}"><td class="pr-6 py-1"><a class="text-navy-700 font-semibold" href="{{ request()->fullUrlWithQuery(['stokis' => $kd, 'souvenir' => 'stokis']) }}">{{ $ps['nama'] }}</a></td><td class="pr-6 py-1">{{ $kd }}</td><td class="pr-6 py-1 {{ $ps['status'] === 'Active' ? '' : 'text-red-600' }}">{{ $ps['status'] }}</td><td class="py-1 text-right font-semibold">{{ $ps['unit'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
        @if($fStokis !== '')<div class="mt-2 text-xs">Difilter Stokis: <b>{{ $perStokis[$fStokis]['nama'] ?? $fStokis }}</b> &mdash; <a class="text-navy-700 font-semibold" href="{{ request()->fullUrlWithQuery(['stokis' => null]) }}">tampilkan semua</a></div>@endif
        @if($fJenis !== '')<div class="mt-2 text-xs">Difilter Jenis Unit: <b>{{ $fJenis === '-' ? '(kosong)' : $fJenis }}</b> &mdash; <a class="text-navy-700 font-semibold" href="{{ request()->fullUrlWithQuery(['jenis' => null]) }}">tampilkan semua</a></div>@endif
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
                    <option value="dasar" @selected($souv === 'dasar')>Daftar souvenir (role ua/pua, tanpa ua_block, tanpa order lama)</option>
                    <option value="stokis" @selected($souv === 'stokis')>Order ke stokis (selain Jakarta)</option>
                    <option value="jakarta" @selected($souv === 'jakarta')>Hanya order ke Stokis Jakarta</option>
                    <option value="tanpa" @selected($souv === 'tanpa')>Belum pernah order sama sekali</option>
                    <option value="terlewat" @selected($souv === 'terlewat')>Hanya order ke Stokis Jakarta, terakhir sebelum batas (tidak masuk)</option>
                    <option value="layak" @selected($souv === 'layak')>Layak souvenir</option>
                    <option value="semua" @selected($souv === 'semua')>Semua</option>
                    <option value="lama" @selected($souv === 'lama')>Tidak pesan &gt; batas</option>
                    <option value="belum" @selected($souv === 'belum')>Belum pernah pesan</option>
                    <option value="blok" @selected($souv === 'blok')>BLOK di Shop</option>
                    <option value="noakun" @selected($souv === 'noakun')>Akun Shop tidak aktif / tidak ditemukan</option>
                </select></div>
            @unless($polos)<div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Total pesanan minimal</label>
                <select name="min_pesanan" class="js-s2 w-full" data-ph="Semua" data-nosearch="1">
                    <option value="">Semua</option>
                    @foreach([1, 2, 3, 5, 10, 20, 50] as $o)<option value="{{ $o }}" @selected((int) $fMin === $o)>&ge; {{ $o }}</option>@endforeach
                </select></div>@endunless
            @unless($polos)<div><label class="block text-xs font-medium text-navy-950/60 mb-1.5">Pesanan yang dihitung</label>
                <select name="pesanan" class="js-s2 w-full" data-ph="Pesanan" data-nosearch="1">
                    <option value="bayar" @selected($mode === 'bayar')>Sudah dibayar (tanpa DLC, EBT, LG)</option>
                    <option value="jkt" @selected($mode === 'jkt')>Sudah dibayar, hanya Kode SKU JKT</option>
                    <option value="semua" @selected($mode === 'semua')>Semua (kecuali batal)</option>
                </select></div>@endunless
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

    @if(!empty($diag))
    <details class="mt-4 bg-white rounded-2xl shadow-card p-4 text-sm">
        <summary class="cursor-pointer font-semibold text-navy-950">Cek pencocokan data Shop
            <span class="font-normal text-navy-950/60">&mdash; {{ number_format($diag['order']) }} pesanan di Shop ({{ $diag['tgl_min'] ?? '-' }} s/d {{ $diag['tgl_max'] ?? '-' }}), cocok ke unit: {{ number_format($diag['cocok']) }}, tidak cocok: {{ number_format($diag['tak_cocok']) }}</span>
        </summary>
        <p class="mt-3 text-navy-950/70">Rentang tanggal di atas adalah pesanan yang sudah di-import. Unit "Belum pernah pesan" bisa berarti belum ada pesanannya di rentang itu, atau nama / No Cab pesanannya tidak cocok dengan unit. Daftar di bawah adalah pesanan Shop yang tidak cocok ke unit Active-YPAI/PUA mana pun (terbanyak dulu); bila ada yang seharusnya unit Anda, lihat penulisan Billing First/Last Name-nya.</p>
        @if(!empty($diag['role']))
        <div class="mt-3 text-xs"><b>Role akun Shop pada unit di atas:</b>
            @foreach($diag['role'] as $nm => $jml)<span class="inline-block mr-3">{{ $nm }} = {{ $jml }}</span>@endforeach
        </div>
        @endif
        <div class="mt-3 overflow-auto max-h-80">
            <table class="w-full text-xs">
                <thead><tr class="text-left text-navy-950/60"><th class="py-1 pr-4">Billing First Name</th><th class="py-1 pr-4">Billing Last Name (No Cab)</th><th class="py-1 pr-4">Jumlah order</th><th class="py-1">Terakhir</th></tr></thead>
                <tbody>
                @foreach($diag['contoh'] as $c)
                    <tr class="border-t border-navy-950/5"><td class="py-1 pr-4">{{ $c['nama'] ?: '-' }}</td><td class="py-1 pr-4">{{ $c['cab'] ?: '-' }}</td><td class="py-1 pr-4">{{ $c['n'] }}</td><td class="py-1">{{ substr((string) $c['tgl'], 0, 10) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </details>
    @endif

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
                    <th class="px-4 py-3">Jenis Unit</th>
                    @unless($polos)<th class="px-4 py-3">Pesanan Terakhir</th>@endunless
                    @unless($polos)<th class="px-4 py-3">ID Pesan</th>@endunless
                    @unless($polos)<th class="px-4 py-3">Vendor / Stokis (Shop)</th>@endunless
                    @unless($polos)<th class="px-4 py-3">Kode SKU</th>@endunless
                    <th class="px-4 py-3">Role di Shop</th>
                    <th class="px-4 py-3">Order ke Stokis ({{ $bulan }} bln)</th>
                    @unless($polos)<th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-center">Total Pesanan</th>@endunless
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
                        <td class="px-4 py-2.5">{{ $r['u']['jenis'] ?? '-' }}</td>
                        @unless($polos)
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            @if($r['tgl'])
                                {{ \Carbon\Carbon::parse($r['tgl'])->format('d/m/Y') }}
                                @if(! empty($r['via']))<div class="text-[10px] text-amber-700">via unit sesama mitra: {{ $r['via'] }}</div>@endif
                                <span class="text-xs text-navy-950/50">({{ $r['hari'] }} hari lalu)</span>
                            @else
                                <span class="text-navy-950/40">Belum ada</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5">{{ $r['order_id'] ?: '-' }}</td>
                        <td class="px-4 py-2.5">{{ $r['vendor'] ?: '-' }}</td>
                        <td class="px-4 py-2.5">{{ $r['rumah'] ?: '-' }}</td>
                        @endunless
                        <td class="px-4 py-2.5">{{ $r['role_shop'] ?: '-' }}</td>
                        <td class="px-4 py-2.5">@forelse($r['stokis_kode'] as $kd){{ $perStokis[$kd]['nama'] }} ({{ $kd }})@if(! $loop->last), @endif @empty <span class="text-navy-950/40">-</span> @endforelse</td>
                        @unless($polos)
                        <td class="px-4 py-2.5"><span class="inline-block text-[11px] font-semibold px-2 py-0.5 rounded-full whitespace-nowrap {{ $warna[$r['souv']] }}" @if($r['alasan_blok']) title="{{ $r['alasan_blok'] }}" @endif>{{ $label[$r['souv']] }}</span>@if($r['alasan_blok'])<div class="text-[10.5px] text-red-600 mt-0.5">{{ $r['alasan_blok'] }}</div>@endif</td>
                        <td class="px-4 py-2.5 text-center">{{ $r['jml'] }}</td>
                        @endunless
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
    .select2-container--default .select2-selection--single .select2-selection__clear { margin-right: 6px; }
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
    })();
</script>
@endpush
