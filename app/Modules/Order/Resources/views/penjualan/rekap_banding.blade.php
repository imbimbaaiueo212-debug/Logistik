@extends('layouts.panel')

@section('title', 'Bandingkan Rekap dengan Excel')

@section('content')
@include('partials.page-header', [
    'title'     => 'Bandingkan Rekap dengan Excel Global Stok',
    'subtitle'  => 'Unggah file Excel Global Stok, lalu lihat selisih per produk dan per kelompok (Jual Stokis, Jkt Aktif, Jkt Pasif, Staterkit). File hanya dibaca sementara dan tidak disimpan.',
    'back'      => route('penjualan.rekap'),
    'backLabel' => 'Rekap Penjualan',
])

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $nmBulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $f = fn ($n) => number_format((float) $n, 0, ',', '.');
    $pesan = $error ?? session('error');
@endphp

@if($pesan)
    <div class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">{{ $pesan }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('penjualan.rekap.banding.proses') }}" enctype="multipart/form-data" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap gap-3 items-center">
    @csrf
    <input type="file" name="berkas" accept=".xlsx,.xlsm" required class="{{ $inp }}">
    <input type="number" name="tahun" value="{{ $tahun }}" class="{{ $inp }} w-28">
    <select name="bulan" class="{{ $inp }}">
        @for($m = 1; $m <= 12; $m++) <option value="{{ $m }}" @selected((int) $bulan === $m)>{{ $nmBulan[$m] }}</option> @endfor
    </select>
    <input type="date" name="sampai_tgl" value="{{ $sampaiTgl }}" title="Opsional: hitung order sampai tanggal ini" class="{{ $inp }}">
    <span class="text-xs text-gray-600 flex items-center gap-2">Stokis Pasif Shop ikut dihitung:
        @foreach($kodeShop as $kd)
            <label class="inline-flex items-center gap-1"><input type="checkbox" name="pasif_kode[]" value="{{ $kd }}" @checked(in_array($kd, $kodePasif))>{{ $kd }}</label>
        @endforeach
    </span>
    <button class="px-4 py-2 rounded-xl bg-[#0f1b3d] text-white text-sm">Bandingkan</button>
</form>

@if(! empty($diag))
    <div class="mb-4 rounded-xl bg-gray-50 border border-gray-200 text-gray-700 text-xs px-4 py-3">Pembacaan file: {{ $diag }}</div>
@endif

@if($hasil)
    @php $r = $hasil['ringkas']; $s = $hasil['sum']; @endphp
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 overflow-x-auto">
        <div class="text-sm mb-3">Produk sama persis: <b>{{ $r['label_sama'] }}</b>, berbeda: <b>{{ $r['label_beda'] }}</b>. Total Excel <b>{{ $f($r['excel_total']) }}</b>, aplikasi <b>{{ $f($r['app_total']) }}</b>, selisih <b>{{ $f($r['app_total'] - $r['excel_total']) }}</b>.</div>
        <table class="text-sm w-full">
            <thead><tr class="text-left text-gray-500"><th class="py-1 pr-4">Kelompok</th><th class="pr-4 text-right">Excel</th><th class="pr-4 text-right">Aplikasi</th><th class="text-right">Selisih</th></tr></thead>
            <tbody>
            @foreach(['stokis' => 'Jual Stokis (Logistik)', 'aktif' => 'Jkt Aktif', 'pasif' => 'Jkt Pasif', 'stat' => 'Staterkit + DLC', 'total' => 'TOTAL JUAL'] as $g => $nm)
                <tr class="border-t"><td class="py-1 pr-4 {{ $g === 'total' ? 'font-semibold' : '' }}">{{ $nm }}</td><td class="pr-4 text-right">{{ $f($s[$g][0]) }}</td><td class="pr-4 text-right">{{ $f($s[$g][1]) }}</td><td class="text-right {{ $s[$g][1] - $s[$g][0] != 0 ? 'text-red-600' : 'text-green-700' }}">{{ $f($s[$g][1] - $s[$g][0]) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 overflow-x-auto">
        <div class="text-xs text-gray-500 mb-2">Diurutkan dari selisih terbesar. Angka di sel: Excel / Aplikasi. Produk dengan selisih 0 disembunyikan.</div>
        <table class="text-sm w-full">
            <thead><tr class="text-left text-gray-500">
                <th class="py-1 pr-3">Label</th><th class="pr-3 text-right">Total Excel</th><th class="pr-3 text-right">Total App</th><th class="pr-3 text-right">Selisih</th>
                <th class="pr-3 text-right">Stokis</th><th class="pr-3 text-right">Aktif</th><th class="pr-3 text-right">Pasif</th><th class="text-right">Staterkit</th>
            </tr></thead>
            <tbody>
            @foreach($hasil['baris'] as $b)
                @continue($b['selisih'] == 0)
                <tr class="border-t">
                    <td class="py-1 pr-3 font-medium">{{ $b['label'] }}@if($b['ada'] === 'excel') <span class="text-xs text-amber-600">(hanya Excel)</span>@elseif($b['ada'] === 'app') <span class="text-xs text-blue-600">(hanya aplikasi)</span>@endif</td>
                    <td class="pr-3 text-right">{{ $f($b['e']['total']) }}</td>
                    <td class="pr-3 text-right">{{ $f($b['a']['total']) }}</td>
                    <td class="pr-3 text-right {{ $b['selisih'] > 0 ? 'text-blue-700' : 'text-red-600' }}">{{ $b['selisih'] > 0 ? '+' : '' }}{{ $f($b['selisih']) }}</td>
                    @foreach(['stokis', 'aktif', 'pasif', 'stat'] as $g)
                        <td class="pr-3 text-right {{ $b['e'][$g] != $b['a'][$g] ? 'text-red-600' : 'text-gray-400' }}">{{ $f($b['e'][$g]) }} / {{ $f($b['a'][$g]) }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
