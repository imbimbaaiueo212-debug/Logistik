<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 26px 34px 34px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
    table { border-collapse: collapse; }
    .judul { text-align: center; font-weight: bold; font-size: 14px; margin: 0 0 10px 0; }
    table.kop { width: 100%; }
    table.kop td { vertical-align: top; }
    table.info td { padding: 3px 4px; font-size: 12px; font-weight: bold; }
    table.info td.k { font-weight: normal; width: 72px; }
    table.info td.t { width: 10px; font-weight: normal; }
    table.ttd { width: 100%; border: 1px solid #888; }
    table.ttd td { border: 1px solid #888; text-align: center; padding: 4px; }
    table.ttd td.h { background: #eee; font-weight: bold; }
    table.items { width: 100%; margin-top: 14px; }
    table.items th, table.items td { border: 1px solid #888; padding: 6px 7px; }
    table.items th { background: #eee; }
    .c { text-align: center; }
    .r { text-align: right; }
    .abu { color: #888; font-style: italic; }
    .foot { position: fixed; bottom: -18px; right: 0; font-size: 10px; color: #444; }
</style>
</head>
<body>
    <div class="judul">{{ $judul }}</div>

    <table class="kop">
        <tr>
            {{-- Kiri: periode + logo --}}
            <td style="width: 24%;">
                <b>Periode: {{ $periode }}</b><br>
                @if(!empty($logo))
                    <img src="{{ $logo }}" style="height: 72px; margin-top: 6px;">
                @endif
            </td>

            {{-- Tengah: info order --}}
            <td style="width: 44%;">
                <table class="info">
                    <tr><td class="k">No. Order</td><td class="t">:</td><td>{{ $nomor }}</td></tr>
                    <tr><td class="k">Tgl Order</td><td class="t">:</td><td>{{ $tanggalPanjang }}</td></tr>
                    <tr><td class="k">Kepada</td><td class="t">:</td><td>{{ $kepada }}</td></tr>
                    <tr><td class="k">Dari</td><td class="t">:</td><td>{{ $dari }}</td></tr>
                    @if(!empty($rujukan))
                    <tr><td class="k">Berdasarkan</td><td class="t">:</td><td>{{ $rujukan }}</td></tr>
                    @endif
                </table>
            </td>

            {{-- Kanan: kotak tanda tangan --}}
            <td style="width: 32%;">
                <table class="ttd">
                    <tr><td class="h">TANDA TANGAN</td></tr>
                    <tr><td class="h" style="font-weight: normal;">Mengetahui</td></tr>
                    <tr>
                        <td style="height: 92px; vertical-align: top;">
                            @if(!empty($disetujui))
                                Jakarta, {{ !empty($waktu) ? substr($waktu, 0, 10) : $tanggal }}<br>
                                @if(!empty($ttd))
                                    <img src="{{ $ttd }}" style="height: 66px; margin-top: 4px;">
                                @endif
                            @else
                                <div class="abu" style="padding-top: 36px;">Menunggu persetujuan</div>
                            @endif
                        </td>
                    </tr>
                    <tr><td style="font-weight: bold;">{{ !empty($disetujui) ? $oleh : '' }}&nbsp;</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th width="34">No</th>
                <th width="90">Label</th>
                <th>Nama Produk</th>
                <th width="70">Jumlah</th>
                <th width="70">Satuan</th>
                <th width="70">Status</th>
                <th width="150">Keterangan</th>
            </tr>
        </thead>
        <tbody>
        @foreach($baris as $b)
            <tr>
                <td class="c">{{ $b['no'] }}</td>
                <td class="c">{{ $b['label'] }}</td>
                <td>{{ $b['produk'] }}</td>
                <td class="r">{{ number_format($b['qty'], 0, ',', '.') }}</td>
                <td class="c">{{ $b['satuan'] }}</td>
                <td class="c">Order</td>
                <td></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="foot">{{ $tanggalCetak ?? '' }}</div>
</body>
</html>
