@extends('layouts.panel')

@section('title', 'Riwayat Serah Terima Souvenir')

@section('content')
<div class="max-w-7xl mx-auto">
    <h1 class="text-2xl font-semibold text-navy-950">Riwayat Serah Terima Souvenir</h1>
    <p class="text-sm text-navy-950/60 mt-1">{{ $periode->nama }} &mdash; setiap baris adalah satu bukti serah terima (bisa berisi banyak unit).</p>
    <div class="mt-4">@include('souvenir::_menu', ['aktif' => 'riwayat'])</div>
    @include('souvenir::_flash')

    <form method="GET" class="mt-4 flex gap-2 items-end flex-wrap">
        <div><label class="block text-xs text-navy-950/60 mb-1">Periode</label>
            <select name="periode" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white">
                @foreach($periodes as $p)<option value="{{ $p->id }}" @selected($p->id === $periode->id)>{{ $p->nama }}</option>@endforeach
            </select></div>
        <div><label class="block text-xs text-navy-950/60 mb-1">Stokis</label>
            <select name="stokis" class="border border-navy-950/15 rounded-xl px-3 py-2 text-sm bg-white">
                <option value="">Semua</option>
                @foreach($stokisList as $s)<option value="{{ $s->kode_stokis }}" @selected($kode === $s->kode_stokis)>{{ $s->nama_stokis }}</option>@endforeach
            </select></div>
        <button class="bg-navy-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Terapkan</button>
    </form>

    <div class="mt-4 bg-white rounded-2xl shadow-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-navy-950/5 text-navy-950/70">
                <tr><th class="text-left px-4 py-3">Tanggal</th><th class="text-left px-4 py-3">Stokis</th><th class="text-left px-4 py-3">Diterima oleh</th><th class="text-left px-4 py-3">Keterangan</th>
                    <th class="text-right px-4 py-3">Unit</th><th class="text-right px-4 py-3">Souvenir</th><th class="text-left px-4 py-3">Status</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($batches as $b)
                    @php $batal = (int) $b->unit_aktif === 0; @endphp
                    <tr class="{{ $batal ? 'text-gray-400' : '' }}">
                        <td class="px-4 py-2.5">{{ \Carbon\Carbon::parse($b->tgl)->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5">{{ $b->nama_stokis }}</td>
                        <td class="px-4 py-2.5">{{ $b->np > 1 ? $b->np . ' penerima' : $b->penerima }}</td>
                        <td class="px-4 py-2.5">{{ $b->keterangan }}</td>
                        <td class="px-4 py-2.5 text-right">{{ $b->unit_aktif }}{{ $b->unit_aktif != $b->unit_total ? ' / ' . $b->unit_total : '' }}</td>
                        <td class="px-4 py-2.5 text-right">{{ $b->qty_aktif }}</td>
                        <td class="px-4 py-2.5">{{ $batal ? 'Dibatalkan' : ($b->unit_aktif != $b->unit_total ? 'Sebagian dibatalkan' : 'Sah') }}</td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                            <a href="{{ route('souvenir.bukti', $b->batch) }}" target="_blank" class="text-navy-700 font-semibold hover:underline">Bukti</a>
                            @unless($batal)
                                <form method="POST" action="{{ route('souvenir.batal-batch', $b->batch) }}" class="inline ml-3"
                                      onsubmit="var a = prompt('Batalkan seluruh bukti ini? Alasan (boleh kosong):'); if (a === null) { return false; } this.alasan.value = a; return true;">
                                    @csrf <input type="hidden" name="alasan" value=""><button class="text-red-600 hover:underline">Batalkan</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Belum ada transaksi serah terima.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $batches->links() }}</div>
</div>
@endsection
