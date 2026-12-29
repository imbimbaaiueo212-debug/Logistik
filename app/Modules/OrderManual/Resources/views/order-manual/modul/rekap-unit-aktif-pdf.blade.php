<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Unit Aktif - Souvenir</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color: #111; margin: 0; }
        .bar { padding: 10px 14px; background: #f3f4f6; border-bottom: 1px solid #d1d5db; display: flex; gap: 10px; align-items: center; font-size: 12px; }
        .bar button { padding: 7px 16px; border: 0; border-radius: 6px; background: #28447F; color: #fff; font-weight: 700; cursor: pointer; }
        .isi { padding: 10px 14px; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        .sub { color: #555; font-size: 9px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #dbe7f5; border: 1px solid #555; padding: 3px 4px; font-size: 8.5px; text-align: left; }
        td { border: 1px solid #999; padding: 2px 4px; vertical-align: top; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .c { text-align: center; }
        .belum { color: #b45309; }
        @media print { .bar { display: none; } .isi { padding: 0; } }
    </style>
</head>
<body>
<div class="bar">
    <button onclick="window.print()">Cetak / Simpan PDF</button>
    <span>Pilih "Simpan sebagai PDF" di jendela cetak.</span>
</div>
<div class="isi">
    <h1>Rekap Unit Aktif - YPAI &mdash; Souvenir Kalender</h1>
    <div class="sub">
        Sumber: Unit Kemitraan &amp; biMBA Shop &middot; Data per {{ $tanggal }} &middot; {{ count($baris) }} unit
        @if($filter !== '') &middot; Filter: {{ $filter }} @endif
    </div>
    <table>
        <thead>
            <tr>
                <th class="c" style="width:24px">No</th>
                <th>Nama Unit</th>
                <th style="width:44px">No Cab</th>
                <th style="width:70px">NIM</th>
                <th style="width:40px">Kelompok</th>
                <th style="width:100px">Pesanan Terakhir</th>
                <th style="width:50px">ID Pesan</th>
                <th>Vendor / Stokis (Shop)</th>
                <th style="width:36px">Rumah</th>
                <th>Role di Shop</th>
                <th class="c" style="width:34px">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($baris as $i => $r)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td><b>{{ $r['nama'] }}</b></td>
                    <td>{{ $r['no_cab'] }}</td>
                    <td>{{ $r['nim'] ?: '-' }}</td>
                    <td>{{ $r['kelompok'] }}</td>
                    <td>
                        @if($r['tgl'])
                            {{ \Carbon\Carbon::parse($r['tgl'])->format('d/m/Y') }} ({{ $r['hari'] }} hr)
                        @else
                            <span class="belum">Belum ada</span>
                        @endif
                    </td>
                    <td>{{ $r['order_id'] ?: '-' }}</td>
                    <td>{{ $r['vendor'] ?: '-' }}</td>
                    <td>{{ $r['rumah'] ?: '-' }}</td>
                    <td>{{ $r['role_shop'] ?: '-' }}</td>
                    <td class="c">{{ $r['jml'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
</body>
</html>
