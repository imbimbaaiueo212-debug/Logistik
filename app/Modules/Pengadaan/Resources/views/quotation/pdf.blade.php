<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 26px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111; }
    table { border-collapse: collapse; }
    h2 { margin: 0 0 8px 0; font-size: 15px; }
    table.info td { padding: 2px 0; vertical-align: top; }
    table.info td.k { width: 78px; }
    table.items { width: 100%; margin-top: 14px; table-layout: fixed; }
    table.items th, table.items td { border: 1px solid #999; padding: 5px 6px; }
    table.items th { background: #eee; }
    .r { text-align: right; }
    .c { text-align: center; }
    table.ttd { width: 100%; margin-top: 24px; }
    table.ttd td.isi { width: 200px; text-align: center; vertical-align: top; }
    .ttd-nama { font-weight: bold; }
</style>
</head>
<body>
    @if(!empty($kop))
        <div style="text-align: center; margin-bottom: 8px;">
            <img src="{{ $kop }}" style="width: 84%;">
        </div>
    @endif

    <h2>{{ $judul }} {{ $nomor }}</h2>

    <table class="info">
        <tr><td class="k">Tgl Order</td><td>: {{ $tanggalPanjang }}</td></tr>
        <tr><td class="k">Kepada</td><td>: {{ $kepada }}</td></tr>
        <tr><td class="k">Dari</td><td>: {{ $dari }}</td></tr>
        @if(!empty($rujukan))
        <tr><td class="k">Berdasarkan</td><td>: {{ $rujukan }}</td></tr>
        @endif
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 39%;">Produk</th>
                <th style="width: 12%;">Label</th>
                <th style="width: 10%;">Qty</th>
                <th style="width: 15%;">Harga</th>
                <th style="width: 19%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
        @foreach($baris as $b)
            <tr>
                <td class="c">{{ $b['no'] }}</td>
                <td>{{ $b['produk'] }}</td>
                <td class="c">{{ $b['label'] }}</td>
                <td class="r">{{ number_format($b['qty'], 0, ',', '.') }}</td>
                <td class="r">{{ number_format($b['harga'], 0, ',', '.') }}</td>
                <td class="r">{{ number_format($b['subtotal'], 0, ',', '.') }}</td>
            </tr>
        @endforeach
            <tr>
                <td colspan="5" class="r"><b>Total</b></td>
                <td class="r"><b>Rp {{ number_format($total, 0, ',', '.') }}</b></td>
            </tr>
        </tbody>
    </table>

    @if(!empty($disetujui))
        <table class="ttd">
            <tr>
                <td></td>
                <td class="isi">
                    Jakarta, {{ !empty($waktu) ? substr($waktu, 0, 10) : $tanggal }}<br>
                    Disetujui oleh,
                    @if(!empty($ttd))
                        <div style="height: 34px; text-align: center;"><img src="{{ $ttd }}" style="height: 64px; position: relative; top: -14px;"></div>
                    @else
                        <br><br><br>
                    @endif
                    <div class="ttd-nama">{{ $oleh }}</div>
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
