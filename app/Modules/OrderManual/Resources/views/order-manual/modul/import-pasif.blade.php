@extends('layouts.panel')

@section('title', 'Import Order Pasif')

@push('styles')
<style>
    .ip-input { width: 100%; border: 1px solid #0F1B331A; border-radius: .75rem; padding: 9px 12px; font-size: 13.5px; background: #fff; color: #0F1B33; }
    .ip-input:focus { outline: none; border-color: #28447F; box-shadow: 0 0 0 3px rgba(40,68,127,.12); }
    .ip-table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 13px; }
    .ip-table th, .ip-table td { padding: 9px 12px; border-bottom: 1px solid #0F1B330F; text-align: left; vertical-align: top; }
    .ip-table thead th { background: #F8F9FB; color: #0F1B3399; font-weight: 600; font-size: 11.5px; text-transform: uppercase; letter-spacing: .02em; }
    .ip-badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 600; }
    .ip-ok { background: #d1fae5; color: #047857; }
    .ip-mirip { background: #fef3c7; color: #92400e; }
    .ip-pilih { background: #fee2e2; color: #b91c1c; }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto">
    <div class="flex items-start justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-navy-950">Import Order Pasif</h1>
            <p class="text-sm text-navy-950/60 mt-1">Unit pasif memesan lewat Excel (tanpa Kasdana). Dua file diimport bersama, hasilnya satu order per unit.</p>
        </div>
        <a href="{{ route('order-manual-modul.manual') }}" class="inline-flex items-center gap-2 bg-white hover:bg-gray-50 border border-navy-950/10 text-navy-950 text-sm font-semibold px-5 py-2.5 rounded-xl">Kembali</a>
    </div>

    @if(session('success'))
        <div class="mt-5 p-4 rounded-xl bg-emerald-50 text-emerald-800 text-sm">{!! \App\Support\HtmlAman::bersih(session('success')) !!}</div>
    @endif
    @if(session('error'))
        <div class="mt-5 p-4 rounded-xl bg-red-50 text-red-700 text-sm">{!! e(session('error')) !!}</div>
    @endif
    @if($errors->any())
        <div class="mt-5 p-4 rounded-xl bg-red-50 text-red-700 text-sm">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>
    @endif

@if($mode === 'index')
    <div class="mt-6 bg-white rounded-2xl shadow-card p-6">
        <h2 class="font-semibold text-navy-950 mb-4">1. Upload file Excel</h2>
        <form method="POST" action="{{ route('order-manual-modul.import-pasif.upload') }}" enctype="multipart/form-data" class="grid md:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-medium text-navy-950/60 mb-1.5">PEMESANAN PASIF (Modul) <span class="text-red-600">*</span></label>
                <input type="file" name="file_modul" accept=".xlsx,.xls" class="ip-input" required>
            </div>
            <div>
                <label class="block text-xs font-medium text-navy-950/60 mb-1.5">PEMESANAN KAOS DAN ATK (boleh kosong)</label>
                <input type="file" name="file_kaos" accept=".xlsx,.xls" class="ip-input">
            </div>
            <div>
                <button type="submit" class="inline-flex items-center gap-2 bg-rust-600 hover:bg-rust-500 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Lanjut ke Pratinjau</button>
            </div>
        </form>
        <p class="text-xs text-navy-950/50 mt-3">Order dibuat dari file Modul Pasif (satu order per unit, semua kode barang). File Kaos &amp; ATK hanya menambahkan <b>siapa yang memesan</b> (nama murid + NIM) pada baris kaos/ATK. Kalau tidak ada pesanan kaos, kosongkan saja. Kedua berkas asli ikut tersimpan.</p>
    </div>

    <div class="mt-6 bg-white rounded-2xl shadow-card p-6 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h2 class="font-semibold text-navy-950">2. Cocokkan dengan order biMBA Shop</h2>
            <p class="text-sm text-navy-950/60 mt-1">Setelah order Shop diimport, ID Pesanan terisi otomatis bila nama unit/No Cab dan barangnya cocok. Tanpa Kasdana.
                Memo yang belum punya ID Pesanan: <b>{{ $belumCocok }}</b> order.</p>
        </div>
        <form method="POST" action="{{ route('order-manual-modul.import-pasif.cocokkan') }}">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Cocokkan Order Shop (Pasif)</button>
        </form>
    </div>

    <div class="mt-6 bg-white rounded-2xl shadow-card p-6">
        <h2 class="font-semibold text-navy-950 mb-4">Daftar order Pasif</h2>
        <form method="GET" action="{{ route('order-manual-modul.import-pasif') }}" class="grid md:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-navy-950/60 mb-1.5">Periode import</label>
                <select name="import" class="ip-input">
                    <option value="0">Semua periode</option>
                    @foreach($riwayat as $r)
                        <option value="{{ $r->id }}" {{ (int) $importId === (int) $r->id ? 'selected' : '' }}>{{ $r->periode }} ({{ $r->created_at?->format('d/m/Y') }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-navy-950/60 mb-1.5">Cari unit / ID / No Cab</label>
                <input type="text" name="cari" value="{{ $cari }}" class="ip-input" placeholder="mis. Gajah">
            </div>
            <div>
                <label class="block text-xs font-medium text-navy-950/60 mb-1.5">ID Pesanan Shop</label>
                <select name="id_shop" class="ip-input">
                    <option value="">Semua</option>
                    <option value="sudah" {{ $statusId === 'sudah' ? 'selected' : '' }}>Sudah terisi</option>
                    <option value="belum" {{ $statusId === 'belum' ? 'selected' : '' }}>Belum terisi</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-navy-700 hover:bg-navy-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Filter</button>
                <a href="{{ route('order-manual-modul.import-pasif') }}" class="text-sm text-navy-950/60 hover:text-rust-600 px-3 py-2.5">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto mt-4 border border-navy-950/10 rounded-xl">
            <table class="ip-table">
                <thead><tr><th>ID Manual</th><th>ID Pesanan Shop</th><th>Nama Unit</th><th>Cabang</th><th>Barang</th><th>Qty</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($memo as $manualId => $baris)
                    @php $h = $baris->first(); $pm = $baris->filter(fn ($x) => str_starts_with((string) $x->notes, 'Pemesan:'))->count(); @endphp
                    <tr>
                        <td class="whitespace-nowrap">{{ $manualId }}</td>
                        <td>@if($h->order_id)<span class="ip-badge ip-ok">{{ $h->order_id }}</span>@else<span class="ip-badge ip-mirip">belum</span>@endif</td>
                        <td class="font-medium">{{ $h->customer_name }}</td>
                        <td>{{ $h->billing_last_name ?: '-' }}</td>
                        <td>
                            <details>
                                <summary class="cursor-pointer">{{ $baris->count() }} jenis @if($pm) &middot; {{ $pm }} kaos/ATK berpemesan @endif</summary>
                                <div class="mt-2 space-y-1 text-[12px]">
                                    @foreach($baris as $x)
                                        <div><b>{{ $x->product_sku }}</b> &times; {{ $x->qty }} &mdash; {{ $x->product_name }}
                                            @if(str_starts_with((string) $x->notes, 'Pemesan:'))<div class="text-blue-700">{{ $x->notes }}</div>@endif
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        </td>
                        <td>{{ $baris->sum('qty') }}</td>
                        <td>{{ $h->status_bimbashop ?: ($h->status ?: 'pending') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-navy-950/50 py-6">Belum ada order Pasif untuk filter ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6 bg-white rounded-2xl shadow-card overflow-x-auto">
        <div class="p-6 pb-2"><h2 class="font-semibold text-navy-950">Riwayat import</h2></div>
        <table class="ip-table">
            <thead><tr><th>Tanggal</th><th>Periode</th><th>Unit</th><th>Baris</th><th>Berkas</th><th></th></tr></thead>
            <tbody>
            @forelse($riwayat as $r)
                <tr>
                    <td class="whitespace-nowrap">{{ $r->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $r->periode }}</td>
                    <td>{{ $r->jumlah_unit }}</td>
                    <td>{{ $r->jumlah_baris }}</td>
                    <td>
                        @if($r->path)<div><a class="text-blue-600 underline" href="{{ route('order-manual-modul.import-pasif.berkas', $r->id) }}">Modul: {{ $r->nama_file ?: 'Unduh' }}</a></div>@endif
                        @if(! empty($r->path_kaos))<div><a class="text-blue-600 underline" href="{{ route('order-manual-modul.import-pasif.berkas', ['id' => $r->id, 'kaos' => 1]) }}">Kaos &amp; ATK: {{ $r->nama_file_kaos ?: 'Unduh' }}</a></div>@endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('order-manual-modul.import-pasif.hapus', $r->id) }}" onsubmit="return confirm('Hapus import ini beserta order memo-nya?')">
                            @csrf @method('DELETE')
                            <button class="bg-red-500 hover:bg-red-600 text-white text-xs px-3 py-1 rounded">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-navy-950/50 py-6">Belum ada import.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

@elseif($mode === 'sheet')
    <div class="mt-6 bg-white rounded-2xl shadow-card p-6">
        <h2 class="font-semibold text-navy-950 mb-1">Pilih sheet (periode)</h2>
        <p class="text-sm text-navy-950/60 mb-4">Satu sheet = satu periode pemesanan.</p>
        <form method="GET" action="{{ route('order-manual-modul.import-pasif.pratinjau') }}" class="grid md:grid-cols-2 gap-4 items-end">
            <input type="hidden" name="token" value="{{ $token }}">
            @if($tokenk)<input type="hidden" name="tokenk" value="{{ $tokenk }}">@endif
            <div>
                <label class="block text-xs font-medium text-navy-950/60 mb-1.5">Modul Pasif: {{ $namaFile }}</label>
                <select name="sheet" class="ip-input" required>
                    <option value="">-- pilih sheet --</option>
                    @foreach($sheets as $sh)
                        <option value="{{ $sh['nama'] }}" {{ $sh['nama'] === $sheet ? 'selected' : '' }}>{{ $sh['nama'] }} ({{ $sh['baris'] }} baris)</option>
                    @endforeach
                </select>
            </div>
            @if($tokenk)
            <div>
                <label class="block text-xs font-medium text-navy-950/60 mb-1.5">Kaos &amp; ATK: {{ $namaFileK }}</label>
                <select name="sheetk" class="ip-input" required>
                    <option value="">-- pilih sheet --</option>
                    @foreach($sheetsK as $sh)
                        <option value="{{ $sh['nama'] }}" {{ $sh['nama'] === $sheetK ? 'selected' : '' }}>{{ $sh['nama'] }} ({{ $sh['baris'] }} baris)</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <button type="submit" class="inline-flex items-center gap-2 bg-rust-600 hover:bg-rust-500 text-white text-sm font-semibold px-5 py-2.5 rounded-xl">Lanjut ke Pratinjau</button>
            </div>
        </form>
    </div>

@else
    <div class="mt-6 bg-white rounded-2xl shadow-card p-6">
        <div class="flex items-start justify-between flex-wrap gap-3">
            <div>
                <h2 class="font-semibold text-navy-950">Pratinjau order memo Pasif</h2>
                <p class="text-sm text-navy-950/60 mt-1">Modul Pasif: {{ $periode }} &middot; sheet "{{ $sheet }}" &middot; {{ count($baris) }} unit &middot; {{ $totalBarisExcel }} baris.
                    @if($kaosAda) <br>Kaos &amp; ATK: {{ $periodeK }} (sheet "{{ $sheetK }}") hanya untuk nama pemesan. @endif</p>
            </div>
            <div class="flex gap-2 text-xs flex-wrap">
                <span class="ip-badge ip-ok">cocok: {{ $ringkas['exact'] + $ringkas['alias'] }}</span>
                <span class="ip-badge ip-mirip">mirip (otomatis): {{ $ringkas['mirip'] }}</span>
                <span class="ip-badge ip-pilih">perlu dipilih: {{ $ringkas['pilih'] + $ringkas['tidak'] }}</span>
            </div>
        </div>

        @if($sudah)
            <div class="mt-4 p-3 rounded-xl bg-amber-50 text-amber-800 text-sm">Periode ini sudah pernah diimport ({{ $sudah->created_at?->format('d/m/Y H:i') }}). Hapus import lamanya di Riwayat bila ingin mengulang.</div>
        @endif
        @if(! empty($unitKaosTanpaModul))
            <div class="mt-4 p-3 rounded-xl bg-amber-50 text-amber-800 text-sm">Unit di file Kaos &amp; ATK yang tidak ada di Modul Pasif (tidak ikut masuk): <b>{{ implode(', ', $unitKaosTanpaModul) }}</b></div>
        @endif

        <form method="POST" action="{{ route('order-manual-modul.import-pasif.simpan') }}" class="mt-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @if($tokenk)<input type="hidden" name="tokenk" value="{{ $tokenk }}">@endif
            <input type="hidden" name="sheet" value="{{ $sheet }}">
            <input type="hidden" name="sheetk" value="{{ $sheetK }}">

            <div class="overflow-x-auto border border-navy-950/10 rounded-xl">
                <table class="ip-table">
                    <thead>
                        <tr><th>Nama unit di Excel</th><th>Barang</th><th>Status</th><th>Unit biMBA Shop (No Cab)</th></tr>
                    </thead>
                    <tbody>
                    @foreach($baris as $b)
                        @php
                            $m = $b['match'];
                            $pilihan = $m['unit'] ? \App\Modules\OrderManual\Services\PasifUnitMatcher::kunci($m['unit']) : '';
                            $kelas = in_array($m['status'], ['exact', 'alias']) ? 'ip-ok' : ($m['status'] === 'mirip' ? 'ip-mirip' : 'ip-pilih');
                            $label = ['exact' => 'cocok', 'alias' => 'cocok (diingat)', 'mirip' => 'mirip', 'pilih' => 'pilih manual', 'tidak' => 'tidak ketemu'][$m['status']];
                        @endphp
                        <tr>
                            <td class="font-medium">{{ $b['nama'] }}</td>
                            <td>
                                {{ $b['jumlah_baris'] }} jenis / {{ $b['jumlah_qty'] }} pcs
                                @if($b['murid'])<div class="text-[11px] text-blue-700">{{ $b['murid'] }} murid memesan kaos/ATK (nama + NIM tertaut)</div>@endif
                                @if($b['selisih'])<div class="text-[11px] text-amber-700">Selisih: {{ implode('; ', $b['selisih']) }}</div>@endif
                                @if($b['asing'])<div class="text-[11px] text-red-600">Kode tak dikenal (dilewati): {{ implode(', ', $b['asing']) }}</div>@endif
                                @if(!empty($b['kurang_min']))<div class="text-[11px] text-amber-700">Di bawah minimum order (baris ini ditolak): {{ implode(' | ', $b['kurang_min']) }}</div>@endif
                            </td>
                            <td>
                                <span class="ip-badge {{ $kelas }}">{{ $label }}</span>
                                @if($m['status'] === 'mirip')<div class="text-[11px] text-amber-700 mt-1">{{ $b['nama'] }} &rarr; {{ $m['unit']['first'] }}</div>@endif
                            </td>
                            <td style="min-width:280px">
                                <select name="pilih[{{ $b['key'] }}]" class="ip-input">
                                    <option value="">-- jangan dibuat --</option>
                                    @foreach($m['kandidat'] as $k)
                                        @php $kv = \App\Modules\OrderManual\Services\PasifUnitMatcher::kunci($k); @endphp
                                        <option value="{{ $kv }}" {{ $kv === $pilihan ? 'selected' : '' }}>{{ $k['first'] }} ({{ $k['last'] ?: '-' }})</option>
                                    @endforeach
                                </select>
                                @if(! $m['kandidat'])<div class="text-[11px] text-red-600 mt-1">Tidak ada unit mirip di biMBA Shop. Periksa penulisan nama atau import data User Shop terbaru.</div>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5 flex items-center gap-3">
                <button type="submit" {{ $sudah ? 'disabled' : '' }}
                        class="inline-flex items-center gap-2 bg-rust-600 hover:bg-rust-500 disabled:opacity-40 text-white text-sm font-semibold px-6 py-2.5 rounded-xl">Simpan jadi Order Memo</button>
                <a href="{{ route('order-manual-modul.import-pasif') }}" class="text-sm text-navy-950/60 hover:text-rust-600">Batal</a>
            </div>
            <p class="text-xs text-navy-950/50 mt-3">Pilihan manual (nama Excel &rarr; unit Shop) diingat, jadi import berikutnya langsung cocok.</p>
        </form>
    </div>
@endif
</div>
@endsection
