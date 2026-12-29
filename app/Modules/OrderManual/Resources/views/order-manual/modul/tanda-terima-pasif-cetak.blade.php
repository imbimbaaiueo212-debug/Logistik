@php
    use App\Modules\OrderManual\Http\Controllers\Modul\TandaTerimaPasifController as TT;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tanda Terima Pasif</title>
    <style>
        @page { size: A5 landscape; margin: 6mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9.5pt; color: #000; margin: 0; }
        .bar { padding: 10px 14px; background: #f3f4f6; border-bottom: 1px solid #d1d5db; display: flex; gap: 10px; align-items: center; }
        .bar button { padding: 7px 16px; border: 0; border-radius: 6px; background: #28447F; color: #fff; font-weight: 700; cursor: pointer; }
        .bar span { color: #555; font-size: 12px; }
        /* lebar layar dibuat sama dengan kertas A5 landscape (210mm - margin 6mm kiri/kanan) */
        .hal { width: 198mm; max-width: 100%; margin: 0 auto; padding: 0; page-break-after: always; }
        .kop { text-align: center; margin-bottom: 4px; }
        .kop img { width: 92%; max-height: 24mm; object-fit: contain; }
        .kop-teks { font-weight: 700; font-size: 14pt; letter-spacing: .5px; border-bottom: 2px solid #000; padding-bottom: 3px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .hal:last-child { page-break-after: auto; }
        table { border-collapse: collapse; width: 100%; }
        .hd td { border: 1px solid #000; padding: 2.5px 6px; }
        .hd .lbl { width: 30mm; font-weight: 700; }
        .hd .sep { width: 12px; border: 0; text-align: center; }
        .kotak { table-layout: fixed; }
        .kotak th, .kotak td { border: 1px solid #000; padding: 3px 4px; text-align: center; word-break: break-word; }
        .kotak th { background: #cfe2f3; }
        .judul { text-align: center; font-weight: 700; font-size: 11pt; margin: 8px 0 4px; }
        .murid th, .murid td { border: 1px solid #000; padding: 3px 4px; }
        .murid th { font-size: 8.5pt; }
        .murid th { background: #e5e7eb; text-align: center; }
        .murid td.c { text-align: center; }
        .murid td { white-space: nowrap; }
        .murid td:nth-child(5) { white-space: normal; }
        .qc { border: 1px solid #000; width: 40mm; height: 24mm; text-align: center; vertical-align: top; font-weight: 700; padding: 3px; }
        [contenteditable] { outline: none; min-width: 60px; display: inline-block; }
        [contenteditable]:hover { background: #fff7cc; }
        @media print {
            .bar { display: none; }
            .hal { width: auto; }
            [contenteditable]:hover { background: none; }
            /* cetak dipadatkan supaya satu unit muat selembar A5 (±13 murid) */
            body { font-size: 8pt; }
            .kop { margin-bottom: 2px; }
            .kop img { max-height: 19mm; }
            .hd td { padding: 1px 5px; }
            .hd .lbl { width: 26mm; }
            .qc { height: 20mm; width: 38mm; }
            .kotak { margin-top: 4px !important; }
            .kotak th, .kotak td { padding: 1.5px 3px; }
            .kotak td[style*="height"] { height: 13px !important; }
            .judul { font-size: 9pt; margin: 4px 0 2px; }
            .murid th, .murid td { padding: 1.5px 3px; }
            .murid th { font-size: 7pt; width: auto !important; }
            .murid td:nth-child(5) { white-space: nowrap; }
        }
    </style>
</head>
<body>
<div class="bar">
    <button onclick="window.print()">Cetak / Simpan PDF</button>
    <span>Kolom Faktur dan Operasional bisa diubah langsung sebelum dicetak (klik teksnya).</span>
</div>

@foreach($units as $u)
    @php
        // kolom ringkasan: kaos per ukuran lalu barang lain
        $kodeKaos   = collect(array_keys($u['total']))->filter(fn ($k) => TT::kodeKaos($k))->sort()->values()->all();
        $urut = ['KPK' => 1, 'TASMBA' => 2, 'BCABS.01' => 3, 'BCABS.02' => 4, 'MAJALAH' => 99];
        $kodeBarang = collect(array_keys($u['total']))->reject(fn ($k) => TT::kodeKaos($k))
            ->sortBy(fn ($k) => sprintf('%02d-%s', $urut[$k] ?? 50, $k))->values()->all();
        $judulKolom = fn ($k) => ($k === 'MAJALAH' && !empty($edisi)) ? $edisi : $k;
        $kodeSemua  = array_merge($kodeKaos, $kodeBarang);
        $adaPanjang = collect($kodeKaos)->contains(fn ($k) => TT::kaosPanjang($k));
    @endphp
    <div class="hal">
        <div class="kop">
            @if(!empty($kop))
                <img src="{{ $kop }}" alt="Kop">
            @else
                <div class="kop-teks">biMBA AIUEO &mdash; Logistik</div>
            @endif
        </div>
        <table>
            <tr>
                <td style="vertical-align: top; width: 68%;">
                    <table class="hd">
                        <tr><td class="lbl">Nomor &amp; Faktur</td><td class="sep">:</td><td>{{ $u['manual_id'] }} &amp; <span contenteditable="true">&nbsp;</span></td></tr>
                        @if($u['id_shop'] !== '')
                        <tr><td class="lbl">ID biMBA Shop</td><td class="sep">:</td><td>{{ $u['id_shop'] }}</td></tr>
                        @endif
                        <tr><td class="lbl">biMBA Unit</td><td class="sep">:</td><td><b>{{ $u['unit'] }}</b>@if($u['no_cab']) ({{ $u['no_cab'] }})@endif</td></tr>
                        <tr><td class="lbl">Status</td><td class="sep">:</td><td>Unit Pasif</td></tr>
                        <tr><td class="lbl">Operasional</td><td class="sep">:</td><td><span contenteditable="true">{{ $u['operasional'] }}</span></td></tr>
                        <tr><td class="lbl">Periode</td><td class="sep">:</td><td>{{ $import->periode }}</td></tr>
                    </table>
                </td>
                <td style="width: 3%"></td>
                <td class="qc" style="vertical-align: top;">Quality Control</td>
            </tr>
        </table>

        <table class="kotak" style="margin-top: 8px;">
            <tr>
                <th style="width: 30mm; text-align:left;">Qty Permintaan</th>
                @foreach($kodeSemua as $k)<th>{{ $judulKolom($k) }}</th>@endforeach
            </tr>
            <tr>
                <td style="text-align:left;"><b>Jumlah</b></td>
                @foreach($kodeSemua as $k)<td><b>{{ $u['total'][$k] }}</b></td>@endforeach
            </tr>
            <tr>
                <th style="text-align:left;">Qty Disiapkan</th>
                @foreach($kodeSemua as $k)<th>{{ $judulKolom($k) }}</th>@endforeach
            </tr>
            <tr>
                <td style="text-align:left; height: 20px;"></td>
                @foreach($kodeSemua as $k)<td></td>@endforeach
            </tr>
        </table>

        <div class="judul">TANDA TERIMA PENGELUARAN BARANG</div>

        <table class="murid">
            <thead>
                <tr>
                    <th style="width:30px">NO</th>
                    <th>NO. KWITANSI</th>
                    <th style="width:80px">TGL BAYAR</th>
                    <th>NIM</th>
                    <th>NAMA MURID</th>
                    <th style="width:64px">UK. KAOS</th>
                    <th style="width:44px">JML KAOS</th>
                    @if($adaPanjang)
                        <th style="width:60px">UK. KAOS PANJANG</th>
                        <th style="width:36px">JML</th>
                    @endif
                    @foreach($kodeBarang as $b)<th style="width:56px">{{ $judulKolom($b) }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($u['murid'] as $i => $m)
                    @php
                        $pendek = collect($m['item'])->filter(fn ($q, $k) => TT::kodeKaos($k) && ! TT::kaosPanjang($k));
                        $panjang = collect($m['item'])->filter(fn ($q, $k) => TT::kaosPanjang($k));
                    @endphp
                    <tr>
                        <td class="c">{{ $i + 1 }}</td>
                        <td>{{ $m['no_kw'] }}</td>
                        <td class="c">{{ $m['tgl_bayar'] }}</td>
                        <td>{{ $m['nim'] }}</td>
                        <td>{{ $m['nama_murid'] }}</td>
                        <td class="c">{{ $pendek->keys()->implode(', ') }}</td>
                        <td class="c">{{ $pendek->sum() ?: '' }}</td>
                        @if($adaPanjang)
                            <td class="c">{{ $panjang->keys()->implode(', ') }}</td>
                            <td class="c">{{ $panjang->sum() ?: '' }}</td>
                        @endif
                        @foreach($kodeBarang as $b)<td class="c">{{ $m['item'][$b] ?? 0 }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

    </div>
@endforeach
</body>
</html>