@extends('layouts.panel')

@section('title', 'Souvenir Unit Aktif - Titipan Stokis')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="flex items-start justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-navy-950">Serah Terima Souvenir &mdash; Unit Aktif di Stokis</h1>
            <p class="text-sm text-navy-950/60 mt-1">Souvenir untuk Unit Aktif yang dititipkan ke stokis. Catat setiap unit yang sudah mengambil souvenirnya.</p>
        </div>
        @if($periode)
        <div class="flex gap-2">
            <a href="{{ route('souvenir.export', ['periode' => $periode->id]) }}" class="inline-flex items-center bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Export Excel</a>
        </div>
        @endif
    </div>

    <div class="mt-4">@include('souvenir::_menu', ['aktif' => 'index'])</div>
    @include('souvenir::_flash')

    @if(! $periode)
        <div class="mt-6 bg-white rounded-2xl shadow-card p-8 text-center">
            <p class="text-navy-950/70">Belum ada daftar souvenir. Daftar unit dan stokisnya diambil dari Rekap Unit Aktif.</p>
            <a href="{{ route('souvenir.sinkron') }}" class="inline-block mt-3 bg-navy-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Ambil dari Rekap Unit Aktif</a>
        </div>
    @else
        <form method="GET" class="mt-4 flex items-center gap-2 text-sm">
            <label class="text-navy-950/60">Periode</label>
            <select name="periode" onchange="this.form.submit()" class="border border-navy-950/15 rounded-xl px-3 py-2 bg-white">
                @foreach($periodes as $p)<option value="{{ $p->id }}" @selected($p->id === $periode->id)>{{ $p->nama }}{{ $p->tanggal_input ? ' ('.$p->tanggal_input->format('d/m/Y').')' : '' }}</option>@endforeach
            </select>
        </form>

        @php
            $pctQty = $total['qty'] ? round($total['diserahkan'] / $total['qty'] * 100) : 0;
        @endphp
        <div class="mt-4 grid grid-cols-2 md:grid-cols-5 gap-3">
            <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Stokis</div><div class="text-2xl font-semibold">{{ $total['stokis'] }}</div></div>
            <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Unit Aktif</div><div class="text-2xl font-semibold">{{ number_format($total['unit']) }}</div></div>
            <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Total souvenir</div><div class="text-2xl font-semibold">{{ number_format($total['qty']) }}</div></div>
            <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Sudah diserahkan</div><div class="text-2xl font-semibold text-emerald-600">{{ number_format($total['diserahkan']) }}</div></div>
            <div class="bg-white rounded-2xl shadow-card p-4"><div class="text-xs text-navy-950/60">Sisa di stokis</div><div class="text-2xl font-semibold text-amber-600">{{ number_format($total['qty'] - $total['diserahkan']) }}</div><div class="text-xs text-navy-950/50">{{ $pctQty }}% selesai</div></div>
        </div>

        <div class="mt-4 bg-white rounded-2xl shadow-card overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-navy-950/5 text-navy-950/70">
                    <tr>
                        <th class="text-left px-4 py-3">Stokis</th>
                        <th class="text-left px-4 py-3">Kode</th>
                        <th class="text-right px-4 py-3">Unit</th>
                        <th class="text-right px-4 py-3">Souvenir</th>
                        <th class="text-right px-4 py-3">Diserahkan</th>
                        <th class="text-right px-4 py-3">Sisa</th>
                        <th class="px-4 py-3 w-48">Progres</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($rekap as $r)
                        @php $pct = $r->qty ? round($r->diserahkan / $r->qty * 100) : 0; @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2.5 font-medium">{{ $r->nama_stokis }}</td>
                            <td class="px-4 py-2.5 text-navy-950/60">{{ $r->kode_stokis }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $r->unit }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $r->qty }}</td>
                            <td class="px-4 py-2.5 text-right text-emerald-700">{{ $r->diserahkan }}</td>
                            <td class="px-4 py-2.5 text-right {{ $r->qty - $r->diserahkan > 0 ? 'text-amber-700 font-semibold' : 'text-gray-400' }}">{{ $r->qty - $r->diserahkan }}</td>
                            <td class="px-4 py-2.5">
                                <div class="h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-2 bg-emerald-500" style="width: {{ $pct }}%"></div></div>
                                <div class="text-[11px] text-navy-950/50 mt-0.5">{{ $pct }}% &middot; {{ $r->unit_selesai }}/{{ $r->unit }} unit selesai</div>
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <a href="{{ route('souvenir.stokis', ['kode' => $r->kode_stokis, 'periode' => $periode->id]) }}" class="text-navy-700 font-semibold hover:underline">Buka</a>
                                <a href="{{ route('souvenir.cetak-daftar', ['kode' => $r->kode_stokis, 'periode' => $periode->id]) }}" target="_blank" class="ml-3 text-navy-950/60 hover:underline">Cetak daftar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-navy-950/5 font-semibold">
                    <tr>
                        <td class="px-4 py-3" colspan="2">Total</td>
                        <td class="px-4 py-3 text-right">{{ number_format($total['unit']) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($total['qty']) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($total['diserahkan']) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($total['qty'] - $total['diserahkan']) }}</td>
                        <td class="px-4 py-3" colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <form method="POST" action="{{ route('souvenir.periode.hapus', $periode) }}" class="mt-4 text-right" onsubmit="return confirm('Hapus periode {{ $periode->nama }} beserta seluruh daftar unitnya? Tidak bisa dikembalikan.')">
            @csrf @method('DELETE')
            <button class="text-xs text-red-600 hover:underline">Hapus periode ini</button>
        </form>
    @endif
</div>
@endsection
