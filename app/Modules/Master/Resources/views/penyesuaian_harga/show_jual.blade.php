@extends('layouts.panel')

@section('title', 'Quotation Jual')

@section('content')
@include('partials.page-header', [
    'title'     => $batch->judulPendek(),
    'subtitle'  => 'Harga jual berlaku mulai ' . ($batch->berlaku_mulai ?? $batch->created_at)->translatedFormat('j F Y') . '. Dihitung otomatis dari Harga Beli penyesuaian. Masuk ke Master Product setelah ACC Jual (tidak menunggu ACC Beli).',
    'back'      => route('penyesuaian-harga-jual.index'),
    'backLabel' => 'Kembali',
])

@include('partials.flash')

@php
    $rp = fn ($v) => $v === null ? '-' : 'Rp ' . number_format((float) $v, 0, ',', '.');
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $card = 'bg-white rounded-2xl shadow-sm border border-gray-100';
    $fmtPengali = fn ($v) => number_format($v, 2, ',', '.');
    // keterangan di bawah setiap nominal: tahun harga + tanggal rilis / berlaku
    $ket = fn (?array $k) => new \Illuminate\Support\HtmlString($k
        ? '<span class="block whitespace-nowrap text-[10px] font-normal leading-tight text-gray-500">Harga ' . e($k['tahun']) . '</span>'
            . ($k['ket'] ? '<span class="block whitespace-nowrap text-[10px] font-normal leading-tight text-gray-500">' . e($k['ket']) . '</span>' : '')
        : '');
    $statusBatch = [
        'menunggu'    => 'bg-amber-100 text-amber-800',
        'menunggu_jual' => 'bg-blue-100 text-blue-800',
        'dipublikasi' => 'bg-green-100 text-green-800',
        'ditolak'     => 'bg-red-100 text-red-800',
    ];
@endphp

<div class="{{ $card }} px-4 py-3 mb-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-gray-600 space-y-0.5">
            <div class="flex items-center gap-2 flex-wrap">
                @php $stTahap = $batch->statusTahap('jual'); @endphp
                <span class="inline-block px-2 py-0.5 rounded-full text-xs {{ $stTahap['warna'] }}">{{ $stTahap['label'] }}</span>
                <span>No RA: <b>{{ $batch->no_ra ?: '-' }}</b> &middot; Supplier: <b>{{ $batch->supplier->nama_supplier ?? '-' }}</b> &middot;</span>
                <span>Surat: <b>{{ $batch->nomor_surat ?: '-' }}</b>@if($batch->tanggal_surat) &middot; {{ $batch->tanggal_surat->format('d/m/Y') }}@endif</span>
            </div>
            @if($bolehReviewJual)
                <div class="text-blue-700">ACC Jual hanya mengubah <b>harga jual</b>. Harga beli tidak ikut berubah; ACC Beli diputuskan terpisah di menu Quotation &rarr; Beli.</div>
            @endif
            @include('master::penyesuaian_harga._bukti_acc')
        </div>
        <a href="{{ route('penyesuaian-harga.show', $batch->id) }}" class="border border-[#162749] text-[#162749] px-4 py-2 rounded-xl text-sm hover:bg-gray-50">
            Lihat di Beli
        </a>
    </div>
</div>
@include('master::penyesuaian_harga._tombol_batal_acc')

{{-- ===================== RUMUS HARGA JUAL (hanya tampil di layar, tidak ikut PDF) ===================== --}}
<div class="{{ $card }} px-4 py-3 mb-4 border-l-4 border-l-[#E85D2A]">
    <div class="font-semibold text-[#162749] text-sm mb-2">Rumus Harga Jual</div>

    @if($sudahJual)
        <div class="text-[11px] text-gray-500 mb-2">Rumus terkunci karena sudah ada ACC Jual. Batalkan ACC Jual untuk mengubahnya.</div>
    @elseif($batch->isBelumFinal() || $batch->status === 'ditolak')
        @if($batch->status === 'ditolak')
            <div class="text-[11px] text-gray-500 mb-2">Dokumen ditolak: rumus tetap bisa diubah untuk menghitung ulang. Harga di Master Product tidak berubah.</div>
        @endif
        <form method="POST" action="{{ route('penyesuaian-harga-jual.pengali', $batch->id) }}" class="flex flex-wrap items-end gap-3 mb-2">
            @csrf
            @if($errors->any()) <div class="w-full text-xs text-red-700">{{ $errors->first() }}</div> @endif
            <div>
                <label class="block text-[11px] text-gray-500 mb-0.5">Pengali <b>Modul</b> (mis. 1,49)</label>
                <input type="text" inputmode="decimal" name="pengali_modul" value="{{ old('pengali_modul', rtrim(rtrim(number_format($pengaliModul, 3, '.', ''), '0'), '.')) }}" class="{{ $inp }} w-28">
            </div>
            <div>
                <label class="block text-[11px] text-gray-500 mb-0.5">Pengali <b>selain Modul</b> (mis. 1,2)</label>
                <input type="text" inputmode="decimal" name="pengali_lain" value="{{ old('pengali_lain', rtrim(rtrim(number_format($pengaliLain, 3, '.', ''), '0'), '.')) }}" class="{{ $inp }} w-28">
            </div>
            <div>
                <label class="block text-[11px] text-gray-500 mb-0.5"><b>Pembulatan</b> ke Rp (100 / 1000 / 0)</label>
                <input type="text" inputmode="numeric" name="pembulatan" value="{{ old('pembulatan', $pembulatan) }}" class="{{ $inp }} w-28">
            </div>
            <div>
                <label class="block text-[11px] text-gray-500 mb-0.5"><b>Harga tambahan</b> Rp per satuan (0 = tanpa)</label>
                <input type="text" inputmode="numeric" name="harga_tambahan" value="{{ old('harga_tambahan', $hargaTambahan) }}" class="{{ $inp }} w-28">
            </div>
            <button class="bg-[#162749] text-white px-4 py-2 rounded-xl text-sm">Simpan &amp; Hitung Ulang</button>
        </form>
        <div class="text-[11px] text-gray-500 mb-2">Pengali kosong atau 0 = tanpa pengali, harga jual mengikuti harga beli (&times;1). Harga tambahan ditambahkan setelah pembulatan (mis. 4.000 + 500 = 4.500); kosong atau 0 = tanpa tambahan. Pembulatan kosong atau 0 = tanpa pembulatan, harga jual = nilai normal.</div>
    @endif

    <div class="text-xs text-gray-700 space-y-0.5">
        <div>&bull; <b>Modul</b> (semua produk Modul): Harga Beli &times; <b>{{ $fmtPengali($pengaliModul) }}</b>@if($pengaliModul == 1) <span class="text-gray-500">(tanpa pengali, sama dengan harga beli)</span>@endif</div>
        <div>&bull; <b>Selain Modul</b>: Harga Beli &times; <b>{{ $fmtPengali($pengaliLain) }}</b>@if($pengaliLain == 1) <span class="text-gray-500">(tanpa pengali, sama dengan harga beli)</span>@endif</div>
        @if($hargaTambahan > 0)
        <div>&bull; <b>Harga tambahan</b>: + Rp {{ number_format($hargaTambahan, 0, ",", ".") }} per satuan, ditambahkan setelah harga dibulatkan (Modul dan Selain Modul). Contoh: 4.000 + 500 = 4.500.</div>
        @endif
        @php
            $fmtRb = fn ($n) => number_format($n, 0, ',', '.');
            $setengah = $pembulatan / 2;
        @endphp
        @if($pembulatan === 0)
            <div>&bull; <b>Pembulatan</b>: <b>tidak digunakan</b>, sehingga Harga Jual Bulat sama dengan Harga Jual Normal (hasil Harga Beli &times; pengali apa adanya).</div>
        @else
        <div>&bull; <b>Pembulatan</b>: harga jual dibulatkan ke <b>Rp {{ $fmtRb($pembulatan) }}</b> terdekat per satuan. Jika sisanya Rp {{ $fmtRb($setengah) }} atau lebih, dibulatkan ke atas; jika kurang, dibulatkan ke bawah.
            Contoh: {{ $fmtRb(floor(3.35 * $pembulatan)) }} &rarr; {{ $fmtRb(3 * $pembulatan) }} &middot; {{ $fmtRb(floor(3.499 * $pembulatan)) }} &rarr; {{ $fmtRb(3 * $pembulatan) }} &middot; {{ $fmtRb(3.5 * $pembulatan) }} &rarr; {{ $fmtRb(4 * $pembulatan) }}.
            Di tabel, kolom Harga Jual Normal = sebelum dibulatkan, Harga Jual Bulat = sesudah dibulatkan.</div>
        @endif
        <div class="text-gray-500">Harga paket = harga jual satuan &times; isi, dihitung saat di-ACC dan tersimpan di Master Product.</div>
    </div>
</div>

@php
    $rs = $ringkasSelisih;
    $fmtRp = fn ($x) => 'Rp ' . number_format(abs($x), 0, ',', '.');
@endphp
<div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-4">
    <div class="{{ $card }} px-4 py-3 border-l-4 border-l-green-600">
        <div class="text-xs text-gray-500">Lebih tinggi dari harga jual saat ini</div>
        <div class="text-lg font-bold text-green-700">&#9650; {{ $rs['naik'] }} produk</div>
    </div>
    <div class="{{ $card }} px-4 py-3 border-l-4 border-l-red-600">
        <div class="text-xs text-gray-500">Lebih rendah dari harga jual saat ini</div>
        <div class="text-lg font-bold text-red-600">&#9660; {{ $rs['turun'] }} produk</div>
    </div>
    <div class="{{ $card }} px-4 py-3 border-l-4 border-l-gray-400">
        <div class="text-xs text-gray-500">Sama dengan harga jual saat ini</div>
        <div class="text-lg font-bold text-gray-600">{{ $rs['sama'] }} produk</div>
    </div>
    <div class="{{ $card }} px-4 py-3 border-l-4 border-l-[#162749]">
        <div class="text-xs text-gray-500">Total produk</div>
        <div class="text-lg font-bold text-[#162749]">{{ $rs['naik'] + $rs['turun'] + $rs['sama'] }} produk</div>
    </div>
</div>

<form method="GET" action="{{ route('penyesuaian-harga-jual.show', $batch->id) }}" class="{{ $card }} p-4 mb-4 flex flex-wrap gap-3 items-end">
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Kelompok</label>
        <select name="kelompok" class="{{ $inp }}">
            <option value="">Semua</option>
            <option value="modul" @selected(request('kelompok') === 'modul')>Modul</option>
            <option value="lainnya" @selected(request('kelompok') === 'lainnya')>Selain Modul (Raport, Seragam, dll)</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Selisih</label>
        <select name="selisih" class="{{ $inp }}">
            <option value="">Semua</option>
            <option value="naik" @selected(request('selisih') === 'naik')>Lebih tinggi dari harga saat ini</option>
            <option value="turun" @selected(request('selisih') === 'turun')>Lebih rendah dari harga saat ini</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Cari nama</label>
        <input type="text" name="cari" value="{{ request('cari') }}" class="{{ $inp }}" placeholder="mis. Modul Baca">
    </div>
    <button class="bg-[#162749] text-white px-4 py-2 rounded-xl text-sm">Filter</button>
    <a href="{{ route('penyesuaian-harga-jual.show', $batch->id) }}" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-xl text-sm">Reset</a>
    <div class="ml-auto">
        <a href="{{ route('penyesuaian-harga-jual.pdf', ['batch' => $batch->id] + request()->query()) }}" target="_blank"
           class="bg-[#E85D2A] text-white px-4 py-2 rounded-xl text-sm">Unduh PDF</a>
    </div>
</form>

@if($bolehManual)
<form id="formManual" method="POST" action="{{ route('penyesuaian-harga-jual.harga-manual', $batch->id) }}">@csrf</form>
<div class="{{ $card }} p-4 mb-4 flex flex-wrap items-end gap-3 text-sm">
    <div class="w-full text-xs text-gray-500">Centang <b>Manual</b> di kolom Aksi (paling kanan) untuk mengisi harga jual per <b>satuan</b> sendiri, tanpa rumus. Centang dilepas = kembali memakai rumus. Harga paket = harga satuan &times; Isi, dihitung saat ACC.</div>
    <div>
        <label class="block text-xs text-gray-600 mb-1">Samakan harga produk yang dicentang</label>
        <input type="number" min="0" step="1" id="hargaSekaligus" placeholder="mis. 3500" class="w-36 rounded-lg border border-gray-300 px-2 py-1.5 text-sm text-right">
    </div>
    <button type="button" id="btnTerapkanManual" class="rounded-lg bg-[#162749] text-white px-3 py-1.5 text-sm">Isi ke yang dicentang</button>
    <button type="submit" form="formManual" onclick="return confirm('Simpan harga manual? Produk yang tidak dicentang memakai rumus.')" class="ml-auto rounded-lg bg-[#E85D2A] text-white px-4 py-1.5 text-sm font-medium">Simpan Harga Manual</button>
</div>
@endif
<style>
    tr.is-manual .rumus-saja { display: none; }
    tr:not(.is-manual) .manual-saja { display: none; }
</style>

<style>
    .tabel-beku { overflow: auto; max-height: calc(100vh - 110px); }
    .tabel-beku thead th { position: sticky; top: 0; z-index: 20; background-color: #162749; }
</style>
@include('master::penyesuaian_harga._keputusan', [
    'aksi'       => route('penyesuaian-harga-jual.setujui', $batch->id),
    'tahap'      => 'Jual',
    'bolehPilih' => $bolehReviewJual,
    'adaFilter'  => request()->filled('kelompok') || request()->filled('selisih') || request()->filled('grup') || request()->filled('cari'),
    'urlReset'   => route('penyesuaian-harga-jual.show', $batch->id),
])
<div class="{{ $card }} tabel-beku">
    <table class="min-w-full text-sm" id="tabelJual">
        <thead class="bg-[#162749] text-white text-xs uppercase">
            <tr>
                <th rowspan="2" class="px-3 py-3 text-left">No</th>
                <th rowspan="2" class="px-3 py-3 text-left">Nama Produk</th>
                <th rowspan="2" class="px-3 py-3 text-left">SKU</th>
                <th colspan="2" class="px-3 pt-3 pb-1 text-center border-l border-white/20">Harga Saat Ini</th>
                <th colspan="3" class="px-3 pt-3 pb-1 text-center border-l border-white/20">Harga Penyesuaian</th>
                <th rowspan="2" class="px-3 py-3 text-right border-l border-white/20">Selisih<br><span class="normal-case font-normal">(Bulat Penyesuaian &minus; Saat Ini)</span></th>
                <th rowspan="2" class="px-3 py-3 text-right border-l border-white/20">Penyesuaian (%)<br><span class="normal-case font-normal">(Selisih &divide; Jual Saat Ini)</span></th>
                <th colspan="2" class="px-3 pt-3 pb-1 text-center border-l border-white/20">Status ACC</th>
                <th rowspan="2" class="px-3 py-3 text-left border-l border-white/20">Keterangan ACC</th>
                <th rowspan="2" class="px-3 py-3 text-left border-l border-white/20">Role</th>
                <th rowspan="2" class="px-3 py-3 text-left">Aksi @if($bolehManual)<label class="block normal-case font-normal text-[10px] whitespace-nowrap" title="Centang semua produk untuk harga manual"><input type="checkbox" id="pilihSemuaManual"> Manual semua</label>@endif</th>
            </tr>
            <tr>
                <th class="px-3 pb-3 text-right border-l border-white/20">Harga Beli</th>
                <th class="px-3 pb-3 text-right">Harga Jual</th>
                <th class="px-3 pb-3 text-right border-l border-white/20">Harga Beli</th>
                <th class="px-3 pb-3 text-right">Harga Jual<br><span class="normal-case font-normal">Normal</span></th>
                <th class="px-3 pb-3 text-right">Harga Jual<br><span class="normal-case font-normal">Bulat</span></th>
                <th class="px-3 pb-3 text-center border-l border-white/20">Konfirmasi</th>
                <th class="px-3 pb-3 text-center">Penyesuaian</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @php
                $grupSebelum = null;
                $nomorGrup = 0;
                $rows = $rows->sortBy(fn ($x) => ($jual[$x->id]['modul'] ?? false) ? 0 : 1)->values();
                // Konfirmasi ACC Jual: true = disesuaikan, false = tidak disesuaikan, null = belum diputuskan
    $cekSesuai = function ($r) use ($batch, $produk, $sudah26) {
        if ($r->diterapkan_pada || (($sudah26[$r->id] ?? false) && $batch->status === 'dipublikasi' && ! $r->ditolak_jual_pada)) {
            return true;
        }
        if ($r->ditolak_jual_pada) {
            return false;
        }

        return $batch->status === 'ditolak' || ($batch->status === 'dipublikasi' && isset($produk[$r->id])) ? false : null;
    };
            @endphp
            @forelse($rows as $r)
                @php $labelGrup = ($jual[$r->id]['modul'] ?? false) ? 'Modul' : 'Selain Modul'; @endphp
                @if($grupSebelum !== $labelGrup)
                    @php $grupSebelum = $labelGrup; $nomorGrup = 0; @endphp
                    <tr class="bg-gray-50 baris-grup"><td colspan="15" class="px-3 py-2 font-semibold text-[#162749]">{{ $labelGrup }}
                        <span class="font-normal text-gray-500">| (harga jual = harga beli &times; {{ $fmtPengali($labelGrup === 'Modul' ? $pengaliModul : $pengaliLain) }}@if($hargaTambahan > 0) + Rp {{ number_format($hargaTambahan, 0, ',', '.') }}@endif)</span></td></tr>
                @endif
                @php
                    $p = $produk[$r->id] ?? null;
                    $j = $jual[$r->id];
                    $lama = $j['lama_satuan'];
                    $baru = $j['baru_satuan'];
                    $sama = $p && ($sudah26[$r->id] ?? false);
                    $persen = ($lama !== null && $lama > 0 && $baru !== null) ? (($baru - $lama) / $lama) * 100 : null;
                    $selisih = ($lama !== null && $baru !== null) ? $baru - $lama : null;
                    $warnaSel = $selisih === null || $selisih == 0 ? 'text-gray-400' : ($selisih > 0 ? 'text-green-700' : 'text-red-600');
                    $panahSel = $selisih === null || $selisih == 0 ? '' : ($selisih > 0 ? '▲ ' : '▼ ');
                    $warnaPct = $persen === null || round($persen, 2) == 0 ? 'text-gray-400' : ($persen > 0 ? 'text-green-700' : 'text-red-600');
                    $panahPct = $persen === null || round($persen, 2) == 0 ? '' : ($persen > 0 ? '▲ ' : '▼ ');
                @endphp
                @php
                    $bisaManual = $bolehManual && $p && ! $r->diterapkan_pada; $barisManual = $bisaManual && $r->harga_jual_manual !== null;
                    $bisaPilih = $bolehReviewJual && $p && ! $r->diterapkan_pada && ! $r->ditolak_jual_pada;
                    $sesuai = $cekSesuai($r);
                @endphp
                <tr class="hover:bg-gray-50 {{ $barisManual ? 'is-manual' : '' }}" data-lama="{{ $lama ?? '' }}" data-rumus="{{ ($j['rumus_satuan'] ?? null) !== null ? round($j['rumus_satuan']) : '' }}" data-kep="{{ $sesuai === true ? 'acc' : ($sesuai === false ? 'tolak' : '') }}">
                    <td class="px-3 py-2 text-gray-500">{{ ++$nomorGrup }}</td>
                    <td class="px-3 py-2">
                        <div class="font-medium">{{ $r->nama }}</div>
                        @php $namaBeda = $p && mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $r->nama))) !== mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $p->name))); @endphp
                        @if($namaBeda)
                            <div class="mt-0.5"><span class="inline-block text-[10px] bg-amber-100 text-amber-800 border border-amber-300 rounded px-1.5 py-0.5">Nama di dokumen beda dari Master &mdash; periksa</span></div>
                        @endif
                        @if($p)
                            <div class="text-[11px] text-gray-400">{{ $p->name }} ({{ $p->label }})
                                <span class="rumus-saja">&middot; <span class="{{ ($j['modul'] ?? false) ? 'text-[#162749]' : 'text-[#E85D2A]' }} font-medium">{{ ($j['modul'] ?? false) ? 'Modul' : 'Bukan Modul' }} &times;{{ $fmtPengali($j['pengali']) }}</span></span>
                                <span class="manual-saja text-purple-700 font-medium">&middot; Harga manual</span>
                            </div>
                        @endif
                        @if((! $p || ($namaBeda && ! $r->disetujui_beli_pada)) && $batch->isBelumFinal() && ! $r->diterapkan_pada && \Illuminate\Support\Facades\Route::has('penyesuaian-harga.cocokkan'))
                            <form method="POST" action="{{ route('penyesuaian-harga.cocokkan', [$batch->id, $r->id]) }}" class="mt-1 flex items-center gap-1">
                                @csrf
                                <select name="product_id" required class="selProduk border border-gray-300 rounded-lg px-2 py-1 text-xs max-w-[280px]">
                                    <option value="">Cocokkan ke produk Master...</option>
                                </select>
                                <button class="bg-[#162749] text-white px-2 py-1 rounded-lg text-xs">Pakai</button>
                            </form>
                            @foreach(($saran[$r->id] ?? []) as $sg)
                                <form method="POST" action="{{ route('penyesuaian-harga.cocokkan', [$batch->id, $r->id]) }}" class="mt-1 flex items-center gap-2 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $sg['id'] }}">
                                    <span class="text-[11px] text-amber-800">{{ $loop->first ? 'Nama mirip di Master:' : 'atau:' }} <b>{{ $sg['name'] }}</b>{{ $sg['label'] ? ' (' . $sg['label'] . ')' : '' }} <span class="text-amber-600">&middot; {{ $sg['skor'] }}% mirip</span></span>
                                    <button class="bg-amber-600 hover:bg-amber-700 text-white px-2 py-0.5 rounded text-[11px]">Pakai ini</button>
                                </form>
                            @endforeach
                        @endif
                    
                    </td>
                    <td class="px-3 py-2 font-mono text-xs text-gray-700 whitespace-nowrap">{{ $p ? ($p->sku ?: ($p->label ?: '-')) : '-' }}</td>
                    <td class="px-3 py-2 text-right border-l border-gray-100">{{ $rp($j['beli_lama']) }}@if($j['beli_lama'] !== null) {{ $ket($ketHarga[$r->id]['beli_lama'] ?? null) }} @endif</td>
                    <td class="px-3 py-2 text-right text-gray-600">{{ $rp($lama) }}@if($lama !== null) {{ $ket($ketHarga[$r->id]['jual_lama'] ?? null) }} @endif</td>
                    <td class="px-3 py-2 text-right border-l border-gray-100 font-semibold">{{ $rp($r->harga_2026) }}{{ $ket($ketHarga[$r->id]['beli_baru'] ?? null) }}</td>
                    <td class="px-3 py-2 text-right text-gray-600">
                        <span class="rumus-saja">
                        @if($j['asli_satuan'] !== null)
                            Rp {{ rtrim(rtrim(number_format($j['asli_satuan'], 2, ',', '.'), '0'), ',') }}
                            {{ $ket($ketHarga[$r->id]['jual_baru'] ?? null) }}
                        @else - @endif
                        </span>
                        <span class="manual-saja">-</span>
                    </td>
                    <td class="px-3 py-2 text-right font-semibold whitespace-nowrap">
                        @if($bisaManual)
                            <span class="rumus-saja">{{ $rp($baru) }}</span>
                            <span class="manual-saja">
                                <input type="number" min="0" step="1" name="harga_manual[{{ $r->id }}]" form="formManual" value="{{ $barisManual ? (float) $r->harga_jual_manual : '' }}" class="inputManual w-24 rounded-lg border border-purple-300 px-2 py-1 text-sm text-right font-semibold">
                            </span>
                        @else
                            {{ $rp($baru) }}@if($j['manual'] ?? false)<div class="text-[10px] font-medium text-purple-700">Manual</div>@endif
                        @endif
                        @if($baru !== null || $bisaManual) {{ $ket($ketHarga[$r->id]['jual_baru'] ?? null) }} @endif
                    </td>
                    <td class="selCell px-3 py-2 text-right whitespace-nowrap font-medium border-l border-gray-100 {{ $warnaSel }}">
                        {{ $selisih === null ? '-' : $panahSel . ($selisih > 0 ? '+' : ($selisih < 0 ? '−' : '')) . 'Rp ' . number_format(abs($selisih), 0, ',', '.') }}
                    </td>
                    <td class="pctCell px-3 py-2 text-right whitespace-nowrap {{ $warnaPct }}">
                        {{ $persen === null ? '-' : $panahPct . ($persen > 0 ? '+' : '') . number_format($persen, 2, ',', '.') . '%' }}
                    </td>
                    <td class="px-3 py-2 text-center border-l border-gray-100"><span class="text-lg text-green-700">&#10003;</span></td>
                    <td class="px-3 py-2 text-center">
                        @if($bisaPilih)
                            @php $lama = old("keputusan.{$r->id}"); @endphp
                            <div class="kep">
                                <label title="ACC"><input type="radio" name="keputusan[{{ $r->id }}]" value="acc" form="formSetujui" {{ $lama === 'acc' ? 'checked' : '' }}><span class="ya">&#10003;</span></label>
                                <label title="Tolak"><input type="radio" name="keputusan[{{ $r->id }}]" value="tolak" form="formSetujui" {{ $lama === 'tolak' ? 'checked' : '' }}><span class="tdk">&#10007;</span></label>
                            </div>
                        @elseif($sesuai === true) <span class="text-lg text-green-700">&#10003;</span>
                        @elseif($sesuai === false) <span class="text-lg text-red-600">&#10007;</span>
                        @else <span class="text-gray-400">-</span>
                        @endif
                        @if($r->diterapkan_pada)
                            <div class="text-[10px] text-green-700 whitespace-nowrap">berlaku {{ $r->diterapkan_pada->format('d/m/Y') }}</div>
                        @elseif($p && $sesuai === null && ! $bisaPilih)
                            <div class="text-[10px] text-gray-500 whitespace-nowrap">Menunggu ACC Jual</div>
                        @endif
                    </td>
                    <td class="px-3 py-2 text-xs border-l border-gray-100">
                        @if($sesuai === true) Harga Jual Penyesuaian
                        @elseif($sesuai === false) Harga Jual Saat Ini
                        @elseif(! $p) Produk belum ketemu
                        @else -
                        @endif
                    </td>
                    <td class="px-3 py-2">
                        <span class="text-xs text-gray-700">{{ $p && $p->role ? ucfirst(str_replace('_', ' ', (string) $p->role)) : '-' }}</span>
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap">
                        @if($p && auth()->user()->isAdmin())
                            <a href="{{ route('penyesuaian-harga-jual.edit', [$batch->id, $r->id]) }}" class="text-blue-600 hover:underline text-xs">Edit</a>
                        @endif
                        @if($bisaManual)
                            <label class="block text-[11px] text-gray-500 mt-1"><input type="checkbox" class="cekManual" {{ $barisManual ? 'checked' : '' }} title="Isi harga jual sendiri (tanpa rumus)"> Manual</label>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="15" class="px-3 py-8 text-center text-gray-400">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
        <script>
            // header 2 baris: baris kedua menempel tepat di bawah baris pertama
            (function () {
                var t = document.getElementById('tabelJual'); if (!t) return;
                function atur() {
                    var tr = t.querySelectorAll('thead tr'); if (tr.length < 2) return;
                    var h = tr[0].getBoundingClientRect().height;
                    tr[1].querySelectorAll('th').forEach(function (th) { th.style.top = h + 'px'; });
                }
                atur(); window.addEventListener('load', atur); window.addEventListener('resize', atur);
            })();
        </script>

</div>

<p class="text-xs text-gray-500 mt-3">
    Harga jual di halaman ini per <b>satuan</b>. Harga paket (dikali isi) dihitung otomatis saat di-ACC dan tersimpan di Master Product.
    ACC Jual di halaman ini tidak mengubah harga beli.
</p>

@if($bolehManual)
<script>
    (function () {
        var rupiah = function (n) { return Math.round(n).toLocaleString('id-ID'); };
        function hitungBaris(tr) {
            var inp = tr.querySelector('.inputManual'); if (!inp) return;
            var lama = parseFloat(tr.dataset.lama);
            var sel = tr.querySelector('.selCell'), pct = tr.querySelector('.pctCell');
            // manual: angka yang diketik; bukan manual: hasil rumus
            var v = parseFloat(tr.classList.contains('is-manual') ? inp.value : tr.dataset.rumus);
            if (isNaN(v) || isNaN(lama) || lama <= 0) { return; }
            [sel, pct].forEach(function (c) { if (c.dataset.kelas === undefined) { c.dataset.kelas = c.className.replace(/\s*text-(gray-400|green-700|red-600)/g, ''); } });
            var d = v - lama, p = d / lama * 100;
            var warna = d === 0 ? 'text-gray-400' : (d > 0 ? 'text-green-700' : 'text-red-600');
            var panah = d === 0 ? '' : (d > 0 ? '\u25B2 ' : '\u25BC ');
            sel.className = sel.dataset.kelas + ' ' + warna;
            pct.className = pct.dataset.kelas + ' ' + warna;
            sel.textContent = panah + (Math.round(d) > 0 ? '+' : (Math.round(d) < 0 ? '\u2212' : '')) + 'Rp ' + rupiah(Math.abs(d));
            pct.textContent = panah + (p > 0 ? '+' : '') + p.toFixed(2).replace('.', ',') + '%';
        }
        function atur(c) {
            var tr = c.closest('tr'), inp = tr.querySelector('.inputManual');
            tr.classList.toggle('is-manual', c.checked);
            if (c.checked) { if (inp.value === '') inp.value = tr.dataset.rumus || ''; }
            else { inp.value = ''; }
            hitungBaris(tr);
        }
        document.querySelectorAll('.cekManual').forEach(function (c) {
            c.addEventListener('change', function () { atur(c); });
        });
        document.querySelectorAll('.inputManual').forEach(function (i) {
            i.addEventListener('input', function () { hitungBaris(i.closest('tr')); });
        });
        // baris yang sudah manual saat halaman dibuka: hitung ulang dari angka manualnya
        document.querySelectorAll('tr.is-manual').forEach(function (tr) { hitungBaris(tr); });
        document.getElementById('pilihSemuaManual').addEventListener('change', function () {
            var on = this.checked;
            document.querySelectorAll('.cekManual').forEach(function (c) { if (c.checked !== on) { c.checked = on; atur(c); } });
        });
        document.getElementById('btnTerapkanManual').addEventListener('click', function () {
            var v = document.getElementById('hargaSekaligus').value, n = 0;
            if (v === '' || isNaN(v)) { alert('Isi harga dulu.'); return; }
            document.querySelectorAll('.cekManual').forEach(function (c) {
                if (c.checked) { var i = c.closest('tr').querySelector('.inputManual'); i.value = v; hitungBaris(c.closest('tr')); n++; }
            });
            if (!n) alert('Centang minimal satu produk di kolom Manual.');
        });
    })();
</script>
@endif
@endsection

@if($batch->isBelumFinal() && count($opsiProduk))
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { max-width: 100%; }
    .select2-container .select2-selection--single { height: 32px; border: 1px solid #d1d5db; border-radius: 0.5rem; background: #fff; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 30px; font-size: 0.75rem; padding-left: 8px; padding-right: 24px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 30px; }
    .select2-dropdown { border-radius: 0.5rem !important; border: 1px solid #e5e7eb !important; font-size: 0.75rem; min-width: 380px; }
    .select2-container--default .select2-results__option--highlighted[aria-selected] { background: #162749; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    (function () {
        var opsi = @json($opsiProduk);
        document.querySelectorAll('select.selProduk').forEach(function (sel) {
            var f = document.createDocumentFragment();
            opsi.forEach(function (o) { var op = document.createElement('option'); op.value = o.id; op.textContent = o.t; f.appendChild(op); });
            sel.appendChild(f);
        });
        var $ = window.jQuery;
        if (!$ || !$.fn.select2) { return; }
        $('select.selProduk').each(function () {
            $(this).select2({ width: '280px', dropdownAutoWidth: true, placeholder: 'Cari produk Master...', allowClear: false });
        });
    })();
</script>
@endpush
@endif
