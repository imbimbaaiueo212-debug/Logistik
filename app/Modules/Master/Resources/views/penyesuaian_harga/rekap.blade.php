@extends('layouts.panel')

@section('title', 'Rekap Quotation ' . ($jenis === 'beli' ? 'Beli' : 'Jual'))

@section('content')
@include('partials.page-header', [
    'title'    => 'Rekap Quotation ' . ($jenis === 'beli' ? 'Beli' : 'Jual'),
    'subtitle' => 'Hanya hasil yang sudah disetujui yang mengubah nilai. Penyesuaian yang belum disetujui tetap menampilkan harga lama (abu-abu).',
    'primary'  => ['url' => route('penyesuaian-harga.rekap.export', request()->query()), 'label' => 'Export Excel'],
])

@include('partials.flash')

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $rp  = fn ($v) => $v === null ? '-' : 'Rp ' . number_format((float) $v, 0, ',', '.');
    $q   = fn ($j) => route('penyesuaian-harga.rekap', array_merge(request()->except(['jenis', 'page']), ['jenis' => $j]));
    $tab = fn ($j) => $jenis === $j ? 'bg-[#162749] text-white' : 'bg-white text-[#162749] border border-gray-300 hover:bg-gray-50';
@endphp

<div class="flex gap-2 mb-3">
    <a href="{{ $q('beli') }}" class="px-5 py-2 rounded-xl text-sm font-semibold {{ $tab('beli') }}">Rekap Beli</a>
    <a href="{{ $q('jual') }}" class="px-5 py-2 rounded-xl text-sm font-semibold {{ $tab('jual') }}">Rekap Jual (paket)</a>
</div>

<form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-end gap-3">
    <input type="hidden" name="jenis" value="{{ $jenis }}">
    <div>
        <label class="block text-xs text-gray-600 mb-1">Tahun berlaku</label>
        <select name="tahun" class="{{ $inp }}">
            <option value="">Semua tahun</option>
            @foreach($tahunList as $t) <option value="{{ $t }}" @selected((string) request('tahun') === (string) $t)>{{ $t }}</option> @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs text-gray-600 mb-1">Cari produk (label / nama)</label>
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="mis. B1A" class="{{ $inp }}">
    </div>
    <button class="bg-[#E85D2A] text-white px-5 py-2 rounded-xl text-sm">Filter</button>
    <a href="{{ route('penyesuaian-harga.rekap', ['jenis' => $jenis]) }}" class="text-sm text-gray-500 hover:text-[#E85D2A] px-2 py-2">Reset</a>
    <span class="ml-auto text-sm text-gray-600"><b>{{ number_format($total, 0, ',', '.') }}</b> produk &middot; <b>{{ $batches->count() }}</b> penyesuaian</span>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-auto max-h-[calc(100vh-300px)]">
    <table class="w-full text-sm border-collapse">
        <thead>
            <tr>
                <th class="sticky top-0 z-20 bg-gray-100 p-3 text-left">Label</th>
                <th class="sticky top-0 z-20 bg-gray-100 p-3 text-left">Produk</th>
                <th class="sticky top-0 z-20 bg-gray-100 p-3 text-left">Jenis</th>
                <th class="sticky top-0 z-20 bg-gray-100 p-3 text-center">Satuan</th>
                <th class="sticky top-0 z-20 bg-gray-200 p-3 text-right border-l-2 border-gray-400">{{ $jenis === 'beli' ? 'Beli awal' : 'Jual awal' }}<div class="text-[10px] font-normal text-gray-500">harga lama</div></th>
                @foreach($batches as $b)
                    @php $n = $setujui[$b->id] ?? 0; $t = $totalBatch[$b->id] ?? 0; @endphp
                    <th class="sticky top-0 z-20 p-2 text-right border-l-2 border-gray-400 {{ $n > 0 ? 'bg-emerald-100' : 'bg-gray-100' }}">
                        <div class="text-[11px] font-semibold text-[#162749]">Harga Penyesuaian</div>
                        <a href="{{ route($jenis === 'beli' ? 'penyesuaian-harga.show' : 'penyesuaian-harga-jual.show', $b->id) }}" class="underline text-[#162749]">{{ $b->no_ra ?: '#' . $b->id }}</a>
                        <div class="text-[11px] font-normal text-gray-700">berlaku {{ ($b->berlaku_mulai ?? $b->created_at)->format('d/m/Y') }}</div>
                        <div class="text-[11px] font-semibold {{ $n > 0 ? 'text-emerald-800' : 'text-gray-500' }}">
                            {{ $n > 0 ? 'Disetujui ' . $n . '/' . $t : 'Belum disetujui' }}
                        </div>
                    </th>
                @endforeach
                <th class="sticky top-0 z-20 bg-gray-200 p-3 text-right border-l-2 border-gray-400">Harga Saat Ini<div class="text-[10px] font-normal text-gray-500">Master Product</div></th>
            </tr>
        </thead>
        <tbody>
            @forelse($baris as $x)
                <tr class="border-t hover:bg-gray-50">
                    <td class="p-2 font-medium whitespace-nowrap">{{ $x['label'] ?: '-' }}</td>
                    <td class="p-2">{{ $x['nama'] }}</td>
                    <td class="p-2 whitespace-nowrap text-xs text-gray-600">{{ $x['jenis'] }}</td>
                    <td class="p-2 text-center">{{ $x['satuan'] ?: '-' }}</td>
                    <td class="p-2 text-right bg-gray-50 border-l-2 border-gray-300 whitespace-nowrap">
                        {{ $rp($x['awal']) }}
                        @if($x['awalTahun'])
                            <div class="text-[10px] text-gray-500">Harga {{ $x['awalTahun'] }}</div>
                        @endif
                    </td>
                    @foreach($batches as $b)
                        @php $c = $x['sel'][$b->id] ?? null; @endphp
                        @if($c === null)
                            <td class="p-2 text-right text-gray-300 border-l-2 border-gray-300">-</td>
                        @elseif($c['ok'])
                            <td class="p-2 text-right bg-emerald-50 font-semibold text-emerald-900 border-l-2 border-gray-300">
                                {{ $rp($c['v']) }}
                                <div class="text-[10px] font-normal text-gray-500 whitespace-nowrap">Harga {{ $infoBatch[$b->id]['tahun'] }}</div>
                                <div class="text-[10px] font-normal text-gray-500 whitespace-nowrap">Rilis {{ $infoBatch[$b->id]['rilis'] ?? '-' }}</div>
                                @if($c['chg'] !== null)
                                    <div class="text-[10px] font-normal {{ $c['chg'] >= 0 ? 'text-red-600' : 'text-green-700' }}">{{ $c['chg'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($c['chg']), 1, ',', '.') }}%</div>
                                @endif
                            </td>
                        @else
                            <td class="p-2 text-right text-gray-400 border-l-2 border-gray-300" title="Belum disetujui: masih harga lama">
                                {{ $rp($c['v']) }}
                                <div class="text-[10px] whitespace-nowrap">Harga {{ $infoBatch[$b->id]['tahun'] }} belum di-ACC</div>
                            </td>
                        @endif
                    @endforeach
                    <td class="p-2 text-right bg-gray-50 font-medium border-l-2 border-gray-300">{{ $rp($x['now']) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ 6 + $batches->count() }}" class="p-8 text-center text-gray-500">Belum ada data penyesuaian harga.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $paginator->links() }}</div>
<p class="mt-2 text-xs text-gray-500">
    @if($jenis === 'beli')
        Beli: nilai berubah setelah baris itu di-ACC Beli. Sebelum disetujui tetap harga lama.
    @else
        Jual (paket) = harga satuan bulat &times; isi. Nilai berubah setelah ACC Jual dan diterapkan ke Master Product. Sebelum itu tetap harga lama.
    @endif
</p>
@endsection
