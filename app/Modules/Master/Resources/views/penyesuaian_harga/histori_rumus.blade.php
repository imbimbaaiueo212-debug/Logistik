@extends('layouts.panel')

@section('title', 'Histori Rumus Harga')

@section('content')
@include('partials.page-header', [
    'title'    => 'Histori Rumus Harga Jual',
    'subtitle' => 'Catatan setiap rumus (pengali, pembulatan, harga tambahan) yang disimpan atau diterapkan, dan harga yang sudah berubah di Master Product.',
])

@include('partials.flash')

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $x   = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, ',', '.'), '0'), ',');
    $rp  = fn ($v) => $v === null ? '-' : 'Rp ' . number_format((float) $v, 0, ',', '.');
    $jenisLabel = ['tercatat' => ['Rumus baru (tercatat)', 'bg-emerald-100 text-emerald-800'], 'simpan' => ['Rumus disimpan', 'bg-blue-100 text-blue-800'], 'terapkan' => ['Diterapkan ke produk', 'bg-green-100 text-green-800'], 'batal_beli' => ['ACC Beli dibatalkan', 'bg-red-100 text-red-800'], 'batal_jual' => ['ACC Jual dibatalkan', 'bg-red-100 text-red-800']];
@endphp

<form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-end gap-3">
    <div>
        <label class="block text-xs text-gray-600 mb-1">Dari tanggal</label>
        <input type="date" name="dari" value="{{ request('dari') }}" class="{{ $inp }}">
    </div>
    <div>
        <label class="block text-xs text-gray-600 mb-1">Sampai tanggal</label>
        <input type="date" name="sampai" value="{{ request('sampai') }}" class="{{ $inp }}">
    </div>
    <div>
        <label class="block text-xs text-gray-600 mb-1">Cari produk (label / nama)</label>
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="mis. B1A" class="{{ $inp }}">
    </div>
    <button class="bg-[#E85D2A] text-white px-5 py-2 rounded-xl text-sm">Filter</button>
    <a href="{{ route('penyesuaian-harga.histori-rumus') }}" class="text-sm text-gray-500 hover:text-[#E85D2A] px-2 py-2">Reset</a>
</form>

@php
    $lamaM = \App\Modules\Master\Models\Product::PENGALI_MODUL;
    $lamaL = \App\Modules\Master\Models\Product::PENGALI_LAINNYA;
    $baruLog = $logAda ? \App\Modules\Master\Models\RumusHargaLog::orderByDesc('created_at')->orderByDesc('id')->first() : null;
    $contoh  = 2158; // contoh harga beli Modul Baca 1A
    $bulatContoh = function ($v, $step) { return $step > 0 ? round($v / $step) * $step : round($v); };
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
    <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl px-4 py-3 text-sm">
        <div class="font-bold mb-1">Rumus 2024 (lama / bawaan)</div>
        Modul &times; {{ $x($lamaM) }}, selain Modul &times; {{ $x($lamaL) }}, pembulatan Rp 1.000.
        <div class="text-xs mt-2 text-amber-800">Contoh Modul Baca 1A: Rp {{ number_format($contoh, 0, ',', '.') }} &times; {{ $x($lamaM) }}
            = Rp {{ number_format($contoh * $lamaM, 2, ',', '.') }}
            &rarr; <b>Rp {{ number_format($bulatContoh($contoh * $lamaM, 1000), 0, ',', '.') }}</b> per satuan.
            Produk yang belum diterapkan lewat Quotation masih memakai rumus ini.</div>
    </div>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-2xl px-4 py-3 text-sm">
        <div class="font-bold mb-1">Rumus baru (terakhir disimpan)</div>
        @if($baruLog)
            Modul &times; {{ $x($baruLog->pengali_modul) }}, selain Modul &times; {{ $x($baruLog->pengali_lain) }}, pembulatan Rp {{ number_format($baruLog->pembulatan, 0, ',', '.') }}@if((int) $baruLog->harga_tambahan > 0), tambahan Rp {{ number_format($baruLog->harga_tambahan, 0, ',', '.') }}@endif.
            @php $nb = (float) $baruLog->pengali_modul; $st = (int) $baruLog->pembulatan; @endphp
            <div class="text-xs mt-2 text-emerald-800">Contoh Modul Baca 1A: Rp {{ number_format($contoh, 0, ',', '.') }} &times; {{ $x($nb) }}
                = Rp {{ number_format($contoh * $nb, 2, ',', '.') }}
                &rarr; <b>Rp {{ number_format($bulatContoh($contoh * $nb, $st) + (int) $baruLog->harga_tambahan, 0, ',', '.') }}</b> per satuan
                (rumus 2024: Rp {{ number_format($bulatContoh($contoh * $lamaM, 1000), 0, ',', '.') }}).
                Berlaku untuk produk yang diterapkan lewat Quotation{{ $baruLog->batch?->no_ra ? ' (' . $baruLog->batch->no_ra . ')' : '' }}.</div>
        @else
            <span class="text-emerald-800">Belum ada rumus baru yang disimpan.</span>
        @endif
    </div>
</div>

{{-- ============ A. Riwayat rumus ============ --}}
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 overflow-x-auto">
    <div class="px-4 py-3 font-semibold text-[#162749] border-b border-gray-100">A. Riwayat rumus (terbaru di atas)</div>
    @if(! $logAda)
        <div class="p-6 text-sm text-gray-500">Tabel histori belum dibuat. Jalankan <code>php artisan migrate</code>.</div>
    @else
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-gray-500 border-b border-gray-100">
                <th class="px-4 py-3">Waktu</th>
                <th class="px-4 py-3">Peristiwa</th>
                <th class="px-4 py-3">Batch / RA</th>
                <th class="px-4 py-3 text-right">Pengali Modul</th>
                <th class="px-4 py-3 text-right">Pengali selain Modul</th>
                <th class="px-4 py-3 text-right">Pembulatan</th>
                <th class="px-4 py-3 text-right">Harga tambahan</th>
                <th class="px-4 py-3">Sebelumnya</th>
                <th class="px-4 py-3">Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse($log as $l)
                @php $jl = $jenisLabel[$l->jenis] ?? [$l->jenis, 'bg-gray-100 text-gray-700']; $sb = $l->sebelum; @endphp
                <tr class="border-b border-gray-50 align-top">
                    <td class="px-4 py-2 whitespace-nowrap">{{ $l->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td class="px-4 py-2"><span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $jl[1] }}">{{ $jl[0] }}</span>
                        @if($l->catatan)<div class="text-xs text-gray-500 mt-1">{{ $l->catatan }}</div>@endif</td>
                    <td class="px-4 py-2">
                        @if($l->batch)
                            <a class="text-[#E85D2A] underline" href="{{ route('penyesuaian-harga-jual.show', $l->batch_id) }}">{{ $l->batch->no_ra ?: ('#' . $l->batch_id) }}</a>
                            <div class="text-xs text-gray-500">{{ $l->batch->judul }}</div>
                        @else - @endif
                    </td>
                    <td class="px-4 py-2 text-right">&times; {{ $x($l->pengali_modul) }}</td>
                    <td class="px-4 py-2 text-right">&times; {{ $x($l->pengali_lain) }}</td>
                    <td class="px-4 py-2 text-right">{{ $rp($l->pembulatan) }}</td>
                    <td class="px-4 py-2 text-right">{{ $rp($l->harga_tambahan) }}</td>
                    <td class="px-4 py-2 text-xs text-gray-600">
                        @if($sb)
                            Modul &times; {{ $x($sb['pengali_modul'] ?? 0) }}, lain &times; {{ $x($sb['pengali_lain'] ?? 0) }},
                            bulat {{ $rp($sb['pembulatan'] ?? 0) }}, tambahan {{ $rp($sb['harga_tambahan'] ?? 0) }}
                        @elseif($l->jenis === 'tercatat')
                            Rumus 2024: Modul &times; {{ $x($lamaM) }}, lain &times; {{ $x($lamaL) }}, bulat Rp 1.000
                        @else - @endif
                    </td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $l->user_nama ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">Belum ada catatan pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    @endif
</div>

{{-- ============ B. Harga yang diterapkan ============ --}}
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
    <div class="px-4 py-3 font-semibold text-[#162749] border-b border-gray-100">B. Harga yang sudah diterapkan ke Master Product</div>
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-gray-500 border-b border-gray-100">
                <th class="px-4 py-3">Tanggal diterapkan</th>
                <th class="px-4 py-3">Label</th>
                <th class="px-4 py-3">Produk</th>
                <th class="px-4 py-3">Batch / RA</th>
                <th class="px-4 py-3 text-right">Harga beli sebelum</th>
                <th class="px-4 py-3 text-right">Harga beli baru</th>
                <th class="px-4 py-3 text-right">Harga jual sebelum</th>
                <th class="px-4 py-3 text-right">Harga jual baru</th>
                <th class="px-4 py-3 text-right">Naik/turun</th>
                <th class="px-4 py-3">Rumus batch</th>
            </tr>
        </thead>
        <tbody>
            @forelse($harga as $r)
                @php
                    $b = $r->batch;
                    $modul = \App\Modules\Master\Models\Product::adalahModul($r->product->jenis ?? null, ($r->grup ?? null) === \App\Modules\Master\Support\PenyesuaianHargaData::GRUP_MODUL);
                    $lama = (float) $r->harga_jual_sebelum; $baru = (float) $r->harga_jual_baru;
                    $persen = $lama > 0 ? ($baru - $lama) / $lama * 100 : null;
                @endphp
                <tr class="border-b border-gray-50">
                    <td class="px-4 py-2 whitespace-nowrap">{{ $r->diterapkan_pada?->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-2 font-medium">{{ $r->product->label ?? '-' }}</td>
                    <td class="px-4 py-2">{{ $r->product->name ?? $r->nama }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $b?->no_ra ?: ('#' . $r->batch_id) }}</td>
                    <td class="px-4 py-2 text-right">{{ $rp($r->harga_beli_sebelum) }}</td>
                    <td class="px-4 py-2 text-right">{{ $rp($r->harga_2026) }}</td>
                    <td class="px-4 py-2 text-right">{{ $rp($r->harga_jual_sebelum) }}</td>
                    <td class="px-4 py-2 text-right font-medium">{{ $rp($r->harga_jual_baru) }}</td>
                    <td class="px-4 py-2 text-right whitespace-nowrap {{ $persen !== null && $persen < 0 ? 'text-green-700' : 'text-red-600' }}">
                        {{ $persen === null ? '-' : (($persen >= 0 ? '▲ ' : '▼ ') . number_format(abs($persen), 1, ',', '.') . '%') }}
                    </td>
                    <td class="px-4 py-2 text-xs text-gray-600 whitespace-nowrap">
                        @if($b) &times; {{ $x($modul ? $b->pengaliModul() : $b->pengaliLain()) }}, bulat {{ $rp($b->pembulatan()) }}@else - @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">Belum ada harga yang diterapkan pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $harga->links() }}</div>
</div>
@endsection
