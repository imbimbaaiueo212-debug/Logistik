<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Daftar Souvenir - {{ $namaStokis }}</title>@include('souvenir::_cetak-css')</head>
<body>
<div class="bar"><button onclick="window.print()">Cetak / Simpan PDF</button><span>Pilih "Simpan sebagai PDF" di jendela cetak.</span></div>
<div class="isi">
    <h1>Daftar Pengambilan Souvenir Unit Aktif</h1>
    <div class="sub">{{ $periode->nama }}</div>
    <table class="meta">
        <tr><td>Stokis</td><td>: <b>{{ $namaStokis }}</b> ({{ $kode }})</td></tr>
        <tr><td>Jumlah unit</td><td>: {{ $items->count() }} unit &middot; {{ $items->sum('qty') }} souvenir{{ request('hanya') === 'belum' ? ' (hanya yang belum diambil)' : '' }}</td></tr>
        <tr><td>Dicetak</td><td>: {{ now()->format('d/m/Y H:i') }}</td></tr>
    </table>
    <table class="d">
        <thead><tr><th style="width:26px">No</th><th style="width:48px">No Cab</th><th>Nama Unit</th><th style="width:40px">Jumlah</th><th style="width:60px">Sudah diambil</th><th style="width:70px">Tanggal</th><th style="width:110px">Nama Penerima</th><th style="width:90px">PIC Stokis / TTD</th></tr></thead>
        <tbody>
            @foreach($items as $n => $i)
                <tr style="min-height:26px;height:26px">
                    <td class="c">{{ $n + 1 }}</td><td class="c">{{ $i->no_cab }}</td><td>{{ $i->nama_unit }}</td>
                    <td class="c">{{ $i->qty }}</td><td class="c">{{ $i->qty_diserahkan ?: '' }}</td>
                    <td class="c">{!! $i->serahTerimas->map(fn ($t) => $t->tgl_serah->format('d/m/Y'))->unique()->implode('<br>') !!}</td>
                    <td>{!! $i->serahTerimas->map(fn ($t) => e($t->penerima))->unique()->implode('<br>') !!}</td>
                    <td class="c">@foreach($i->serahTerimas as $t)@if($t->pic_stokis)<div>{{ $t->pic_stokis }}</div>@endif @if($t->tanda_tangan)<img src="{{ $t->tanda_tangan }}" alt="" style="max-height:24px;max-width:74px;display:block;margin:1px auto">@endif @endforeach</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="ttd">
        <div>Penitip (Logistik)<div class="gap"></div>(................................)</div>
        <div>Stokis<div class="gap"></div>(................................)</div>
    </div>
</div>
</body>
</html>
