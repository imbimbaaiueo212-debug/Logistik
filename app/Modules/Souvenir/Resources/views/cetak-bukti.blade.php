<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Bukti Serah Terima Souvenir</title>@include('souvenir::_cetak-css')</head>
<body>
<div class="bar"><button onclick="window.print()">Cetak / Simpan PDF</button><span>Pilih "Simpan sebagai PDF" di jendela cetak.</span></div>
<div class="isi">
    <h1>Bukti Serah Terima Souvenir</h1>
    <div class="sub">{{ $periode->nama }}</div>
    @if($batal)<div class="batal">TRANSAKSI INI DIBATALKAN</div>@endif
    <table class="meta">
        <tr><td>Dititipkan di stokis</td><td>: <b>{{ $stokis }}</b></td></tr>
        @if($kepala->keterangan)<tr><td>Keterangan</td><td>: {{ $kepala->keterangan }}</td></tr>@endif
        <tr><td>No bukti</td><td>: {{ strtoupper(substr($kepala->batch, 0, 8)) }}</td></tr>
    </table>
    <table class="d">
        <thead><tr><th style="width:26px">No</th><th style="width:50px">No Cab</th><th>Nama Unit</th><th style="width:44px">Jumlah</th><th style="width:70px">Tgl Terima</th><th style="width:110px">Diterima oleh</th><th style="width:110px">PIC Stokis</th><th style="width:60px">Foto</th><th style="width:44px">Status</th></tr></thead>
        <tbody>
            @foreach($trx as $n => $t)
                <tr style="{{ $t->dibatalkan_at ? 'color:#999;text-decoration:line-through' : '' }}">
                    <td class="c">{{ $n + 1 }}</td><td class="c">{{ $t->item->no_cab }}</td><td>{{ $t->item->nama_unit }}</td>
                    <td class="c">{{ $t->qty }}</td><td class="c">{{ $t->tgl_serah->format('d/m/Y') }}</td><td>{{ $t->penerima }}</td>
                    <td style="height:38px">{{ $t->pic_stokis }}@if($t->tanda_tangan)<img src="{{ $t->tanda_tangan }}" alt="" style="max-height:34px;max-width:96px;display:block;margin:2px auto 0">@endif</td>
                    <td class="c" style="height:38px">@if($t->foto_path && isset($fotoUrl))<img src="{{ $fotoUrl($t) }}" alt="" style="max-height:44px;max-width:56px">@endif</td>
                    <td class="c">{{ $t->dibatalkan_at ? 'Batal' : 'Sah' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><td colspan="3" class="r"><b>Total souvenir</b></td><td class="c"><b>{{ $totalQty }}</b></td><td colspan="5"></td></tr></tfoot>
    </table>
    <div class="ttd">
        <div>Yang menyerahkan (Stokis / Logistik)<div class="gap"></div>(................................)</div>
    </div>
</div>
</body>
</html>
