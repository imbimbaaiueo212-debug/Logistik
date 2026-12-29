@extends('layouts.panel')

@section('title', 'Tanda Terima Pasif')

@section('content')
@php
    $kolomTetap = ['KPK', 'TASMBA', 'BCABS.01', 'BCABS.02', 'MAJALAH'];
    $adaLain = collect($units)->contains(fn ($u) => collect($u['total'])->keys()->contains(
        fn ($k) => ! \App\Modules\OrderManual\Http\Controllers\Modul\TandaTerimaPasifController::kodeKaos($k) && ! in_array($k, $kolomTetap, true)
    ));
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
@endphp
<div class="max-w-6xl mx-auto">
    <div class="flex items-start justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-navy-950">Tanda Terima Pasif</h1>
            <p class="text-sm text-navy-950/60 mt-1">Unit pasif yang memesan kaos / ATK, lengkap dengan nama murid dan NIM dari file Kaos &amp; ATK.</p>
        </div>
        @if($import && count($units))
            <a href="{{ route('order-manual-modul.tanda-terima.cetak', ['import' => $import->id, 'edisi' => $edisi]) }}" target="_blank"
               class="inline-flex items-center gap-2 bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">
                Cetak semua unit ({{ count($units) }})
            </a>
        @endif
    </div>

    <form method="GET" class="mt-5 bg-white rounded-2xl shadow-card p-5 flex items-end gap-3 flex-wrap">
        <div>
            <label class="block text-xs font-medium text-navy-950/60 mb-1.5">Periode import</label>
            <select name="import" onchange="this.form.submit()" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white min-w-[280px]">
                @forelse($imports as $im)
                    <option value="{{ $im->id }}" @selected($import && $import->id === $im->id)>{{ $im->periode }} ({{ $im->sheet }})</option>
                @empty
                    <option value="">Belum ada import Order Pasif</option>
                @endforelse
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-navy-950/60 mb-1.5">Edisi majalah (judul kolom)</label>
            <input type="text" name="edisi" value="{{ $edisi }}" placeholder="mis. M122" maxlength="12"
                   class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white w-40">
        </div>
        <button type="submit" class="bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Terapkan</button>
    </form>

    <div class="mt-5 bg-white rounded-2xl shadow-card overflow-auto" style="max-height: calc(100vh - 150px);">
        <style>.tt-sticky thead th{position:sticky;top:0;z-index:10;background:#f9fafb;box-shadow:0 1px 0 #e5e7eb}</style>
        <table class="w-full text-sm tt-sticky">
            <thead>
                <tr class="text-left text-[11.5px] uppercase text-navy-950/60 bg-gray-50">
                    <th class="px-4 py-3">Unit</th>
                    <th class="px-4 py-3">Cabang</th>
                    <th class="px-4 py-3">ID Manual</th>
                    <th class="px-4 py-3">ID Pesan biMBA Shop</th>
                    <th class="px-4 py-3 text-center">Murid</th>
                    <th class="px-4 py-3">Kaos (paket)</th>
                    <th class="px-4 py-3 text-center">KPK</th>
                    <th class="px-4 py-3 text-center">TASMBA</th>
                    <th class="px-4 py-3 text-center">BCABS.01</th>
                    <th class="px-4 py-3 text-center">BCABS.02</th>
                    <th class="px-4 py-3 text-center">Majalah</th>
                    @if($adaLain)
                        <th class="px-4 py-3">Lainnya</th>
                    @endif
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($units as $u)
                    <tr class="border-t border-navy-950/5 align-top">
                        <td class="px-4 py-3 font-semibold text-navy-950">{{ $u['unit'] }}</td>
                        <td class="px-4 py-3">{{ $u['no_cab'] ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $u['manual_id'] }}</td>
                        <td class="px-4 py-3">
                            @if($u['id_shop'] !== '')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">{{ $u['id_shop'] }}</span>
                            @else
                                <span class="text-navy-950/30" title="Belum ada pesanan biMBA Shop yang cocok / belum diimport">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center font-semibold">{{ count($u['murid']) }}</td>
                        @php
                            $kaos = collect($u['total'])->filter(fn ($q, $k) => \App\Modules\OrderManual\Http\Controllers\Modul\TandaTerimaPasifController::kodeKaos($k));
                            $lain = collect($u['total'])->reject(fn ($q, $k) => \App\Modules\OrderManual\Http\Controllers\Modul\TandaTerimaPasifController::kodeKaos($k) || in_array($k, $kolomTetap, true));
                        @endphp
                        <td class="px-4 py-3 text-[12.5px]">
                            @forelse($kaos as $kode => $qty)
                                <span class="inline-block mr-1.5 whitespace-nowrap"><span class="text-navy-950/60">{{ $kode }}</span> <b>{{ $fmt($qty) }}</b>@if(!$loop->last),@endif</span>
                            @empty
                                <span class="text-navy-950/30">-</span>
                            @endforelse
                        </td>
                        @foreach($kolomTetap as $k)
                            <td class="px-4 py-3 text-center">
                                @if(($u['total'][$k] ?? 0) > 0)
                                    <b>{{ $fmt($u['total'][$k]) }}</b>
                                @else
                                    <span class="text-navy-950/30">-</span>
                                @endif
                            </td>
                        @endforeach
                        @if($adaLain)
                            <td class="px-4 py-3 text-[12.5px]">
                                @foreach($lain as $kode => $qty)
                                    <span class="inline-block mr-1.5 whitespace-nowrap"><span class="text-navy-950/60">{{ $kode }}</span> <b>{{ $fmt($qty) }}</b></span>
                                @endforeach
                            </td>
                        @endif
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('order-manual-modul.tanda-terima.cetak', ['import' => $import->id, 'manual_id' => $u['manual_id'], 'edisi' => $edisi]) }}" target="_blank"
                               class="inline-flex px-3 py-1.5 rounded-lg bg-navy-700 hover:bg-navy-800 text-white text-xs font-semibold">Cetak</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ 12 + ($adaLain ? 1 : 0) }}" class="px-4 py-12 text-center text-navy-950/40">
                        Belum ada unit dengan pemesanan kaos / ATK. Pastikan file Kaos &amp; ATK ikut diimport di menu Order Pasif.
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection