@extends('layouts.panel')

@section('title', 'Quotation')

@section('content')
@include('partials.page-header', [
    'title'     => $batch->judulPendek(),
    'subtitle'  => 'Berlaku ' . ($batch->berlaku_mulai ?? $batch->created_at)->translatedFormat('j F Y') . '. Harga Saat Ini percetakan dibandingkan dengan harga di aplikasi (Harga Beli), lalu persentase penyesuaian ke harga penyesuaian dihitung ulang dari harga aplikasi.',
    'back'      => route('penyesuaian-harga.index'),
    'backLabel' => 'Kembali',
])

@include('partials.flash')

@php
    $rp = fn ($v) => $v === null ? '-' : 'Rp ' . number_format((float) $v, 0, ',', '.');
    $pct = fn ($v) => $v === null ? '-' : ($v > 0 ? '+' : '') . number_format($v, 2, ',', '.') . '%';
    $badge = [
        'sama_beli'   => ['Sama dengan harga saat ini', 'bg-green-100 text-green-800'],
        'sama_jual'   => ['Sama (Harga Jual)', 'bg-blue-100 text-blue-800'],
        'beda'        => ['Beda dari harga saat ini', 'bg-red-100 text-red-800'],
        'belum_cocok' => ['Produk belum ketemu', 'bg-gray-100 text-gray-600'],
    ];
    $statusBatch = [
        'menunggu'    => 'bg-amber-100 text-amber-800',
        'menunggu_jual' => 'bg-blue-100 text-blue-800',
        'dipublikasi' => 'bg-green-100 text-green-800',
        'ditolak'     => 'bg-red-100 text-red-800',
    ];
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $card = 'bg-white rounded-2xl shadow-sm border border-gray-100';
    $fmtPengali = fn ($v) => number_format($v, 2, ',', '.');
    // keterangan di bawah setiap nominal: tahun harga + tanggal rilis / berlaku
    $ket = fn (?array $k) => new \Illuminate\Support\HtmlString($k
        ? '<span class="block whitespace-nowrap text-[10px] font-normal leading-tight text-gray-500">Harga ' . e($k['tahun']) . '</span>'
            . ($k['ket'] ? '<span class="block whitespace-nowrap text-[10px] font-normal leading-tight text-gray-500">' . e($k['ket']) . '</span>' : '')
        : '');
@endphp

{{-- ===================== STATUS IMPORT / ACC ===================== --}}
@if($batch)
    @php $belumCocokBatch = collect($status)->filter(fn ($s) => $s === 'belum_cocok')->count(); @endphp
    <div class="{{ $card }} px-4 py-3 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-semibold text-[#162749]">{{ $batch->judulPendek() }}</span>
                    @php $stTahap = $batch->statusTahap('beli'); @endphp
                <span class="inline-block px-2 py-0.5 rounded-full text-xs {{ $stTahap['warna'] }}">{{ $stTahap['label'] }}</span>
                </div>
                <div class="text-xs text-gray-600 mt-1 space-y-0.5">
                    <div>
                        No RA: <b>{{ $batch->no_ra ?: '-' }}</b> &middot; Supplier: <b>{{ $batch->supplier->nama_supplier ?? '-' }}</b>
                    </div>
                    <div>
                        Surat: <b>{{ $batch->nomor_surat ?: '-' }}</b>
                        @if($batch->tanggal_surat) &middot; {{ $batch->tanggal_surat->format('d/m/Y') }} @endif
                        @if($batch->berlaku_mulai) &middot; berlaku mulai <b>{{ $batch->berlaku_mulai->format('d/m/Y') }}</b> @endif
                    </div>
                    <div>Diimport oleh {{ $batch->creator->name ?? '-' }} pada {{ $batch->created_at->format('d/m/Y H:i') }}</div>
                    <details class="pt-1" @if($errors->any()) open @endif>
                        <summary class="cursor-pointer text-[#E85D2A] underline">Ubah info (supplier, judul, nomor surat, tanggal)</summary>
                        <form method="POST" action="{{ route('penyesuaian-harga.ubah-info', $batch->id) }}" class="mt-2 grid grid-cols-1 md:grid-cols-4 gap-2 max-w-4xl">
                            @csrf
                            @if($errors->any()) <div class="md:col-span-4 text-red-700">{{ $errors->first() }}</div> @endif
                            <div class="md:col-span-4">
                                <label class="block text-[11px] text-gray-500 mb-0.5">Supplier</label>
                                <select name="supplier_id" class="{{ $inp }} w-full">
                                    <option value="">-- Belum dipilih --</option>
                                    @foreach($suppliers as $sp)
                                        <option value="{{ $sp->id }}" @selected((string) old('supplier_id', $batch->supplier_id) === (string) $sp->id)>{{ $sp->nama_supplier }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-[11px] text-gray-500 mb-0.5">Judul (kosong = otomatis)</label>
                                <input type="text" name="judul" value="{{ old('judul', $batch->judul) }}" maxlength="150" placeholder="{{ 'Perubahan Harga ' . ($batch->berlaku_mulai ?? $batch->created_at)->translatedFormat('F Y') }}" class="{{ $inp }} w-full">
                            </div>
                            <div>
                                <label class="block text-[11px] text-gray-500 mb-0.5">Nomor surat</label>
                                <input type="text" name="nomor_surat" value="{{ old('nomor_surat', $batch->nomor_surat) }}" maxlength="100" class="{{ $inp }} w-full">
                            </div>
                            <div>
                                <label class="block text-[11px] text-gray-500 mb-0.5">Tanggal surat</label>
                                <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', $batch->tanggal_surat?->format('Y-m-d')) }}" class="{{ $inp }} w-full">
                            </div>
                            <div>
                                <label class="block text-[11px] text-gray-500 mb-0.5">Berlaku mulai</label>
                                <input type="date" name="berlaku_mulai" value="{{ old('berlaku_mulai', ($batch->berlaku_mulai ?? $batch->created_at)->format('Y-m-d')) }}" required class="{{ $inp }} w-full">
                            </div>
                            <div class="flex items-end"><button class="bg-[#162749] text-white px-4 py-2 rounded-xl text-sm">Simpan</button></div>
                        </form>
                    </details>
                    @if($batch->catatan) <div>Catatan: {{ $batch->catatan }}</div> @endif
                    @if($batch->reviewed_at)
                        <div>
                            {{ $batch->status === 'ditolak' ? 'Ditolak' : 'Disetujui' }} oleh {{ $batch->reviewer->name ?? '-' }}
                            pada {{ $batch->reviewed_at->format('d/m/Y H:i') }}
                            @if($batch->catatan_review) &middot; {{ $batch->catatan_review }} @endif
                        </div>
                    @endif
                    @include('master::penyesuaian_harga._bukti_acc')
                    <div class="pt-1 space-y-1">
                        @foreach($batch->files as $f)
                            <div class="flex items-center gap-1">
                                <a href="{{ route('penyesuaian-harga.berkas', [$batch->id, $f->id]) }}" target="_blank"
                                   class="text-[#E85D2A] underline">{{ $f->labelJenis() }} ({{ $f->nama }})</a>
                                @if(in_array($f->jenis, ['lampiran', 'data'], true) && $batch->isBelumFinal())
                                    <form method="POST" action="{{ route('penyesuaian-harga.lampiran-hapus', [$batch->id, $f->id]) }}" class="inline"
                                          onsubmit="return confirm('{{ $f->jenis === 'data' ? 'Hapus berkas ini? (Item harga yang sudah terbaca tidak ikut terhapus.)' : 'Hapus lampiran ini?' }}')">
                                        @csrf
                                        <button type="submit" class="text-red-500 hover:text-red-700 px-1" title="Hapus lampiran">&times;</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach

                        @if($batch->isMenunggu())
                        <details class="pt-1">
                            <summary class="cursor-pointer text-[#162749] underline">+ Tambah data harga (Modul / Raport / Seragam)</summary>
                            <form method="POST" action="{{ route('penyesuaian-harga.data', $batch->id) }}" enctype="multipart/form-data" class="mt-2 flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="file" name="data[]" multiple required accept=".pdf,.xls,.xlsx,.csv,.txt" class="{{ $inp }}">
                                <button class="bg-[#162749] text-white px-4 py-2 rounded-xl text-sm">Baca &amp; tambahkan</button>
                                <span class="text-[11px] text-gray-400">Item yang sudah ada dilewati; item baru ditambahkan ke daftar ini.</span>
                            </form>
                            @if($errors->has('data') || $errors->has('data.*'))
                                <div class="text-xs text-red-600 mt-1">{{ $errors->first('data') ?: $errors->first('data.*') }}</div>
                            @endif
                        </details>
                        @endif

                        @if($batch->isMenunggu() && \Illuminate\Support\Facades\Route::has('penyesuaian-harga.hapus-baris'))
                        <details class="pt-1">
                            <summary class="cursor-pointer text-red-600 underline">&minus; Hapus baris yang salah terbaca</summary>
                            <div class="mt-2 space-y-2">
                                <form method="POST" action="{{ route('penyesuaian-harga.hapus-baris', $batch->id) }}" onsubmit="return confirm('Hapus semua baris yang statusnya Produk belum ketemu?')">
                                    @csrf
                                    <input type="hidden" name="mode" value="belum_ketemu">
                                    <button class="border border-red-300 text-red-600 px-3 py-1.5 rounded-xl text-sm">Hapus semua baris &quot;Produk belum ketemu&quot;</button>
                                </form>
                                <form method="POST" action="{{ route('penyesuaian-harga.hapus-baris', $batch->id) }}" class="flex flex-wrap items-center gap-2" onsubmit="return confirm('Hapus baris pada rentang nomor ini?')">
                                    @csrf
                                    <input type="hidden" name="mode" value="rentang">
                                    <span class="text-xs text-gray-600">Atau hapus nomor dokumen (angka kecil "dok.")</span>
                                    <input type="number" min="1" name="dari" required class="{{ $inp }} w-20" placeholder="dari">
                                    <span class="text-xs text-gray-600">sampai</span>
                                    <input type="number" min="1" name="sampai" required class="{{ $inp }} w-20" placeholder="sampai">
                                    <button class="border border-red-300 text-red-600 px-3 py-1.5 rounded-xl text-sm">Hapus rentang</button>
                                </form>
                            </div>
                        </details>
                        @endif

                        <details class="pt-1">
                            <summary class="cursor-pointer text-[#162749] underline">+ Tambah surat / lampiran / bukti</summary>
                            <form method="POST" action="{{ route('penyesuaian-harga.lampiran', $batch->id) }}" enctype="multipart/form-data" class="mt-2 flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="file" name="lampiran[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="{{ $inp }}">
                                <button class="bg-[#162749] text-white px-4 py-2 rounded-xl text-sm">Upload</button>
                                <span class="text-[11px] text-gray-400">PDF, gambar, Word, Excel. Maks 10 MB per file. Tidak mengubah harga.</span>
                            </form>
                            @if($errors->has('lampiran') || $errors->has('lampiran.*'))
                                <div class="text-xs text-red-600 mt-1">{{ $errors->first('lampiran') ?: $errors->first('lampiran.*') }}</div>
                            @endif
                        </details>
                    </div>
                </div>
            </div>

        </div>

        @if($batch->status !== 'dipublikasi')
            <form method="POST" action="{{ route('penyesuaian-harga.hapus', $batch->id) }}" class="mt-2"
                  onsubmit="return confirm('Hapus import #{{ $batch->id }} beserta berkasnya? Harga di Master Product tidak berubah.')">
                @csrf
                <button class="text-xs text-red-600 underline">Hapus import ini</button>
            </form>
        @endif

        @if($batch->isMenunggu())
            <div class="mt-3 border-t border-gray-100 pt-3">
                <div class="text-sm text-gray-700 mb-2">
                    Setelah ACC Beli, <b>harga beli langsung masuk</b> ke Master Product (kolom harga beli / NILAI HARGA Supplier). Harga jual <b>tidak ikut berubah</b>;
                    ACC Jual diputuskan terpisah di menu Quotation &rarr; Jual dan boleh dilakukan lebih dulu.
                </div>
                @if($belumCocokBatch > 0)
                    <div class="text-xs bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-3 py-2 mb-2">
                        {{ $belumCocokBatch }} item belum ketemu produknya di Master Product, jadi tidak ikut dipublikasikan.
                    </div>
                @endif

                @if($bolehReview)
                    <div class="text-xs text-gray-600 mb-2">ACC / tolak dilakukan per produk di kolom <b>Penyesuaian</b>, lalu satu kali <b>Submit Keputusan</b> di atas tabel.</div>
                    {{-- ===== Penghitung persentase (tambahan, sementara). Import dokumen & ACC lama tetap berjalan ===== --}}
                    @if(\Illuminate\Support\Facades\Route::has('penyesuaian-harga.hitung-persen'))
                    <div class="mb-3 border border-amber-200 bg-amber-50 rounded-xl px-3 py-3">
                        <div class="text-sm font-semibold text-[#162749] mb-1">Hitung harga beli baru dengan persentase <span class="text-[11px] font-normal text-amber-700">(tambahan, sementara)</span></div>
                        <div class="text-[11px] text-gray-600 mb-2">Harga beli baru = Harga Beli aplikasi sekarang &times; (1 + persen), lalu dibulatkan. Hasilnya mengisi kolom Harga Penyesuaian; setelah itu ACC Beli seperti biasa. Angka dokumen percetakan disimpan dan bisa dikembalikan.</div>
                        <form method="POST" id="formPersen" action="{{ route('penyesuaian-harga.hitung-persen', $batch->id) }}" class="flex flex-wrap items-end gap-2" onsubmit="return kirimPersen(event)">
                            @csrf
                            <div>
                                <label class="block text-[11px] text-gray-500 mb-0.5">Persentase (%)</label>
                                <input type="number" step="0.01" name="persen" id="persenInput" placeholder="mis. 10 atau -5" class="{{ $inp }} w-32" required>
                            </div>
                            <input type="hidden" name="cakupan" id="persenCakupan" value="semua">
                            <div>
                                <label class="block text-[11px] text-gray-500 mb-0.5">Pembulatan</label>
                                <select name="pembulatan" id="persenBulat" class="{{ $inp }}">
                                    <option value="100" selected>Rp 100</option>
                                    <option value="1000">Rp 1.000</option>
                                    <option value="1">Rp 1</option>
                                    <option value="0">Tanpa pembulatan</option>
                                </select>
                            </div>
                            <button type="button" id="btnPratinjau" class="bg-white border border-[#162749] text-[#162749] px-4 py-2 rounded-xl text-sm">Pratinjau</button>
                            <button type="submit" class="bg-amber-600 text-white px-4 py-2 rounded-xl text-sm">Terapkan ke Harga Penyesuaian</button>
                            <button type="submit" formaction="{{ route('penyesuaian-harga.kembalikan-persen', $batch->id) }}" formnovalidate onclick="return confirm('Kembalikan Harga Penyesuaian ke angka dokumen percetakan?')" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-xl text-sm">Kembalikan ke harga dokumen</button>
                        </form>
                    </div>
                    @endif
                @else
                    <div class="text-xs text-gray-500">Menunggu ACC dari admin lain.</div>
                @endif
            </div>
        @elseif($batch->isMenungguJual())
            <div class="mt-3 border-t border-gray-100 pt-3 text-sm text-blue-800 bg-blue-50 rounded-xl px-3 py-2">
                Keputusan Beli sudah disimpan{{ $batch->acc_beli_at ? ' pada ' . $batch->acc_beli_at->format('d/m/Y H:i') : '' }}. Harga beli yang di-ACC sudah masuk ke Master Product.
                Keputusan Jual belum lengkap (menu Quotation &rarr; Jual).
                <a href="{{ route('penyesuaian-harga-jual.show', $batch->id) }}" class="underline font-medium">Buka halaman Jual</a>
            </div>
        @endif
    </div>
@endif
@include('master::penyesuaian_harga._tombol_batal_acc')


@php
    // surat + lampiran yang bisa dilihat di jendela "Lihat Surat"
    $dokumen = $batch->files->whereIn('jenis', ['surat', 'lampiran'])->values()->map(fn ($f) => [
        'url'   => route('penyesuaian-harga.berkas', [$batch->id, $f->id]),
        'nama'  => $f->nama,
        'label' => $f->labelJenis(),
        'ext'   => strtolower(pathinfo($f->path, PATHINFO_EXTENSION)),
    ]);
@endphp

{{-- ===================== RINGKASAN ===================== --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
    @foreach([['Total item', $ringkas['total'], 'text-[#162749]'], ['Sama dengan harga saat ini', $ringkas['sama'], 'text-green-700'], ['Beda dari harga saat ini', $ringkas['beda'], 'text-red-700'], ['Produk belum ketemu', $ringkas['belum_cocok'], 'text-gray-600']] as [$l, $v, $c])
        <div class="{{ $card }} px-4 py-3">
            <div class="text-xs text-gray-500">{{ $l }}</div>
            <div class="text-2xl font-bold {{ $c }}">{{ $v }}</div>
        </div>
    @endforeach
</div>

{{-- ===================== FILTER ===================== --}}
<form method="GET" action="{{ route('penyesuaian-harga.show', $batch->id) }}" class="{{ $card }} p-4 mb-4 flex flex-wrap gap-3 items-end">
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Kelompok</label>
        <select name="grup" class="{{ $inp }}">
            <option value="">Semua</option>
            @foreach($grupList as $g) <option value="{{ $g }}" @selected(request('grup') === $g)>{{ $g }}</option> @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Harga saat ini</label>
        <select name="status" class="{{ $inp }}">
            <option value="">Semua</option>
            @foreach($badge as $k => $b) <option value="{{ $k }}" @selected(request('status') === $k)>{{ $b[0] }}</option> @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Kesesuaian</label>
        <select name="kesesuaian" class="{{ $inp }}">
            <option value="">Semua</option>
            <option value="sesuai" @selected(request('kesesuaian') === 'sesuai')>Sudah sesuai</option>
            <option value="tidak" @selected(request('kesesuaian') === 'tidak')>Tidak sesuai</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Cari nama</label>
        <input type="text" name="cari" value="{{ request('cari') }}" class="{{ $inp }}" placeholder="mis. Kaos Seragam">
    </div>
    <button class="bg-[#162749] text-white px-4 py-2 rounded-xl text-sm">Filter</button>
    <a href="{{ route('penyesuaian-harga.show', $batch->id) }}" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-xl text-sm">Reset</a>
    <div class="ml-auto flex items-center gap-2">
        @if($dokumen->isNotEmpty())
            <button type="button" onclick="bukaSurat()" class="border border-[#162749] text-[#162749] px-4 py-2 rounded-xl text-sm hover:bg-gray-50">{{ $dokumen->count() > 1 ? 'Lihat Surat & Lampiran' : 'Lihat Surat' }}</button>
        @endif
        <a href="{{ route('penyesuaian-harga.show', $batch->id) }}?rekap=beda" class="border border-red-300 text-red-700 px-4 py-2 rounded-xl text-sm hover:bg-red-50">Rekap Beda dari harga saat ini</a>
            <a href="{{ route('penyesuaian-harga.pdf', ['batch' => $batch->id] + request()->query()) }}" target="_blank" id="linkPdf"
       class="bg-[#E85D2A] text-white px-4 py-2 rounded-xl text-sm">Unduh PDF</a>
    </div>
</form>

{{-- ===================== REKAP BEDA DARI HARGA SAAT INI ===================== --}}
@if($modeRekap && $rekapBeda)
@php $rk = $rekapBeda; $qr = request()->only(['grup', 'cari', 'arah', 'urut']) + ['export' => 'beda']; @endphp
<div class="{{ $card }} p-4 mb-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <div class="font-semibold text-[#162749]">Rekap Beda dari harga saat ini</div>
            <div class="text-xs text-gray-500">Produk yang Harga Saat Ini percetakan-nya tidak sama dengan Harga Beli di aplikasi.</div>
        </div>
        <a href="{{ route('penyesuaian-harga.show', $batch->id) }}" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-xl text-sm">&larr; Kembali ke daftar</a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <div class="rounded-xl border border-gray-100 px-3 py-2"><div class="text-xs text-gray-500">Total beda dari harga saat ini</div><div class="text-xl font-semibold text-red-700">{{ $rk['total_beda'] }}</div></div>
        <div class="rounded-xl border border-gray-100 px-3 py-2"><div class="text-xs text-gray-500">Harga aplikasi lebih tinggi</div><div class="text-xl font-semibold text-[#162749]">{{ $rk['tinggi'] }}</div></div>
        <div class="rounded-xl border border-gray-100 px-3 py-2"><div class="text-xs text-gray-500">Harga aplikasi lebih rendah</div><div class="text-xl font-semibold text-[#162749]">{{ $rk['rendah'] }}</div></div>
        <div class="rounded-xl border border-gray-100 px-3 py-2"><div class="text-xs text-gray-500">Per kelompok</div>
            <div class="text-xs text-gray-700 mt-1">@forelse($rk['per_grup'] as $g => $n) {{ $g }}: <b>{{ $n }}</b>@if(! $loop->last) &middot; @endif @empty - @endforelse</div></div>
    </div>

    <form method="GET" action="{{ route('penyesuaian-harga.show', $batch->id) }}" class="flex flex-wrap gap-3 items-end mb-3">
        <input type="hidden" name="rekap" value="beda">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Kelompok</label>
            <select name="grup" class="{{ $inp }}">
                <option value="">Semua</option>
                @foreach($grupList as $g) <option value="{{ $g }}" @selected(request('grup') === $g)>{{ $g }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Selisih</label>
            <select name="arah" class="{{ $inp }}">
                <option value="">Semua</option>
                <option value="tinggi" @selected(request('arah') === 'tinggi')>Aplikasi lebih tinggi</option>
                <option value="rendah" @selected(request('arah') === 'rendah')>Aplikasi lebih rendah</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Urutkan</label>
            <select name="urut" class="{{ $inp }}">
                <option value="no" @selected(request('urut', 'no') === 'no')>Nomor</option>
                <option value="selisih" @selected(request('urut') === 'selisih')>Selisih terbesar</option>
                <option value="nama" @selected(request('urut') === 'nama')>Nama A-Z</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Cari nama</label>
            <input type="text" name="cari" value="{{ request('cari') }}" class="{{ $inp }}" placeholder="mis. Kaos Dewasa">
        </div>
        <button class="bg-[#162749] text-white px-4 py-2 rounded-xl text-sm">Filter</button>
        <a href="{{ route('penyesuaian-harga.show', $batch->id) }}?rekap=beda" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-xl text-sm">Reset</a>
        <a href="{{ route('penyesuaian-harga.show', $batch->id) }}?{{ http_build_query($qr) }}" class="ml-auto bg-green-600 text-white px-4 py-2 rounded-xl text-sm">Unduh Excel</a>
    </form>

    <div class="tabel-beku border border-gray-100 rounded-xl">
        <table class="min-w-full text-sm">
            <thead class="bg-[#162749] text-white text-xs uppercase">
                <tr>
                    <th class="px-3 py-3 text-left">No</th>
                    <th class="px-3 py-3 text-left">Nama Produk</th>
                    <th class="px-3 py-3 text-right">Harga Saat Ini<br><span class="normal-case font-normal">Percetakan</span></th>
                    <th class="px-3 py-3 text-right">Harga Saat Ini<br><span class="normal-case font-normal">Aplikasi (Harga Beli)</span></th>
                    <th class="px-3 py-3 text-right">Selisih</th>
                    <th class="px-3 py-3 text-right">Harga Penyesuaian<br><span class="normal-case font-normal">Pengajuan</span></th>
                    <th class="px-3 py-3 text-right">Penyesuaian<br><span class="normal-case font-normal">(%)</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @php $grupRk = null; @endphp
                @forelse($rk['baris'] as $x)
                    @if(request('urut', 'no') === 'no' && $grupRk !== $x['grup'])
                        @php $grupRk = $x['grup']; @endphp
                        <tr class="bg-gray-50"><td colspan="7" class="px-3 py-2 font-semibold text-[#162749]">{{ $x['grup'] }}</td></tr>
                    @endif
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-2 text-gray-500">{{ $x['no'] }}</td>
                        <td class="px-3 py-2">
                            <div class="font-medium">{{ $x['nama'] }}</div>
                            @if($x['master'])<div class="text-[11px] text-gray-400">{{ $x['master'] }}@if($x['label']) ({{ $x['label'] }})@endif</div>@endif
                        </td>
                        <td class="px-3 py-2 text-right">{{ $rp($x['h24']) }}</td>
                        <td class="px-3 py-2 text-right">{{ $rp($x['app']) }}</td>
                        <td class="px-3 py-2 text-right font-medium {{ $x['selisih'] === null ? 'text-gray-400' : ($x['selisih'] > 0 ? 'text-green-700' : 'text-red-700') }}">
                            {{ $x['selisih'] === null ? '-' : ($x['selisih'] > 0 ? '+' : '') . number_format($x['selisih'], 0, ',', '.') }}
                        </td>
                        <td class="px-3 py-2 text-right font-semibold">{{ $rp($x['h26']) }}</td>
                        <td class="px-3 py-2 text-right text-gray-500">{{ $pct($x['naik']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-8 text-center text-gray-400">Tidak ada produk yang beda dari harga saat ini untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-xs text-gray-500 mt-2">Selisih = Harga Beli aplikasi &minus; Harga Saat Ini percetakan. Hijau = aplikasi lebih tinggi, merah = aplikasi lebih rendah. Menampilkan {{ count($rk['baris']) }} dari {{ $rk['total_beda'] }} produk.</p>
</div>
@endif

{{-- ===================== TABEL ===================== --}}
<style>
    .tabel-beku { overflow: auto; max-height: calc(100vh - 110px); }
    .tabel-beku thead th { position: sticky; top: 0; z-index: 20; background-color: #162749; }
</style>
@if(! $modeRekap)
    @include('master::penyesuaian_harga._keputusan', [
        'aksi'       => route('penyesuaian-harga.setujui', $batch->id),
        'tahap'      => 'Beli',
        'bolehPilih' => $bolehReview,
        'adaFilter'  => request()->filled('grup') || request()->filled('status') || request()->filled('kesesuaian') || request()->filled('cari'),
        'urlReset'   => route('penyesuaian-harga.show', $batch->id),
    ])
@endif
<div class="{{ $card }} tabel-beku {{ $modeRekap ? 'hidden' : '' }}">
    <table class="min-w-full text-sm" id="tabelBeli">
        <thead class="bg-[#162749] text-white text-xs uppercase">
            <tr>
                <th rowspan="2" class="px-3 py-3 text-left">No</th>
                <th rowspan="2" class="px-3 py-3 text-left">Nama Produk</th>
                <th rowspan="2" class="px-3 py-3 text-left">SKU</th>
                <th rowspan="2" class="px-3 py-3 text-right">Harga Saat Ini</th>
                <th rowspan="2" class="px-3 py-3 text-right">Harga Saat Ini<br><span class="normal-case font-normal">Aplikasi</span></th>
                <th rowspan="2" class="px-3 py-3 text-right">Selisih</th>
                <th rowspan="2" class="px-3 py-3 text-right">Harga Penyesuaian</th>
                <th rowspan="2" class="px-3 py-3 text-right">Penyesuaian<br><span class="normal-case font-normal">(%)</span></th>
                @if($bolehReview)<th rowspan="2" class="px-3 py-3 text-right">Pratinjau<br><span class="normal-case font-normal">Beli baru (persen)</span></th>
                <th rowspan="2" class="px-3 py-3 text-right">Selisih Pratinjau<br><span class="normal-case font-normal">Harga Saat Ini Aplikasi &rarr; Pratinjau</span></th>@endif
                <th colspan="2" class="px-3 pt-3 pb-1 text-center border-l border-white/20">Status ACC</th>
                <th rowspan="2" class="px-3 py-3 text-left border-l border-white/20">Keterangan ACC</th>
            </tr>
            <tr>
                <th class="px-3 pb-3 text-center border-l border-white/20">Konfirmasi</th>
                <th class="px-3 pb-3 text-center">Penyesuaian</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @php
    $grupSebelum = null;
    // Konfirmasi ACC Beli: true = disesuaikan, false = tidak disesuaikan, null = belum diputuskan
    $cekSesuai = function ($r) use ($batch, $produk, $sudah26) {
        if ($r->beliSudahMasuk() || (($sudah26[$r->id] ?? false) && ! $batch->isMenunggu() && $batch->status !== 'ditolak')) {
            return true;
        }
        if ($r->ditolak_beli_pada) {
            return false;
        }

        return $batch->status === 'ditolak' || ($batch->status === 'dipublikasi' && isset($produk[$r->id])) ? false : null;
    };
@endphp
            @forelse($rows as $r)
                @if($grupSebelum !== $r->grup)
                    @php $grupSebelum = $r->grup; @endphp
                    <tr class="bg-gray-50 baris-grup"><td colspan="{{ $bolehReview ? 13 : 11 }}" class="px-3 py-2 font-semibold text-[#162749]">{{ $r->grup }}</td></tr>
                @endif
                @php
                    $p   = $produk[$r->id] ?? null;
                    $st  = $status[$r->id];
                    $j   = $jual[$r->id];
                    // Setelah dipublikasi, harga beli aplikasi di produk sudah 2026; pakai harga sebelum diubah sebagai pembanding
                    $beliApp = $p ? $r->hargaBeliLama($p) : null;
                    $app = $beliApp !== null ? (float) $beliApp : null;
                    $h24 = (float) $r->harga_2024;
                    $h26 = (float) $r->harga_2026;
                    $selisih  = round($h26 - $h24);   // sama dengan PDF: Harga Penyesuaian - Harga Saat Ini
                    $naikPdf  = $h24 > 0 ? (($h26 - $h24) / $h24) * 100 : null;
                @endphp
                @php
                    $bisaPilih = $bolehReview && $p && ! $r->beliSudahMasuk() && ! $r->ditolak_beli_pada && ! ($sudah26[$r->id] ?? false);
                    $sesuai = $cekSesuai($r);
                @endphp
                <tr class="hover:bg-gray-50" data-kep="{{ $sesuai === true ? 'acc' : ($sesuai === false ? 'tolak' : '') }}">
                    <td class="px-3 py-2 text-gray-500">{{ $loop->iteration }}
                        @if($batch->isMenunggu())<div class="text-[10px] text-gray-400 whitespace-nowrap">dok. {{ $r->no }}</div>@endif
                    </td>
                    <td class="px-3 py-2">
                        <div class="font-medium">{{ $r->nama }}</div>
                        @php $namaBeda = $p && mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $r->nama))) !== mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $p->name))); @endphp
                        @if($namaBeda)
                            <div class="mt-0.5"><span class="inline-block text-[10px] bg-amber-100 text-amber-800 border border-amber-300 rounded px-1.5 py-0.5">Nama di dokumen beda dari Master &mdash; periksa</span></div>
                        @endif
                        @if($p)
                            <div class="text-[11px] text-gray-400">{{ $p->name }} ({{ $p->label }})</div>
                        @endif
                        @if((! $p || ($namaBeda && ! $r->disetujui_beli_pada && ! $r->diterapkan_pada)) && $batch->isMenunggu() && \Illuminate\Support\Facades\Route::has('penyesuaian-harga.cocokkan'))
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
                                    <span class="text-[11px] text-amber-800">{{ $loop->first ? 'Nama mirip di Master:' : 'atau:' }} <b>{{ $sg['name'] }}</b>{{ $sg['label'] ? ' (' . $sg['label'] . ')' : '' }} <span class="text-amber-600">· {{ $sg['skor'] }}% mirip</span></span>
                                    <button class="bg-amber-600 hover:bg-amber-700 text-white px-2 py-0.5 rounded text-[11px]">Pakai ini</button>
                                </form>
                            @endforeach
                        @endif
                    </td>
                    <td class="px-3 py-2 font-mono text-xs text-gray-700 whitespace-nowrap">{{ $p ? ($p->sku ?: ($p->label ?: '-')) : '-' }}</td>
                    <td class="px-3 py-2 text-right">{{ $rp($h24) }}{{ $ket($ketHarga[$r->id]['dokumen'] ?? null) }}</td>
                    <td class="px-3 py-2 text-right">{{ $rp($app) }}@if($app !== null) {{ $ket($ketHarga[$r->id]['beli_lama'] ?? null) }} @endif</td>
                    <td class="px-3 py-2 text-right whitespace-nowrap {{ $selisih > 0 ? 'text-green-700' : ($selisih < 0 ? 'text-red-700' : 'text-gray-400') }}">
                        {{ ($selisih > 0 ? '+' : ($selisih < 0 ? '−' : '')) . 'Rp ' . number_format(abs($selisih), 0, ',', '.') }}
                    </td>
                    <td class="px-3 py-2 text-right font-semibold">{{ $rp($h26) }}
                        {{ $ket($ketHarga[$r->id]['beli_baru'] ?? null) }}
                        @if($r->harga_2026_asli !== null)
                            <div class="text-[10px] font-normal text-amber-700">dihitung persen; dokumen: {{ $rp((float) $r->harga_2026_asli) }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-2 text-right text-gray-500">{{ $pct($naikPdf) }}</td>
                    @if($bolehReview)
                        <td class="px-3 py-2 text-right text-amber-700 font-medium pratinjau" data-beli="{{ $bisaPilih && $app !== null ? $app : '' }}">-</td>
                        <td class="px-3 py-2 text-right selisih-pratinjau text-gray-400">-</td>
                    @endif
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
                        @if($r->diterapkan_pada && $r->beliSudahMasuk())
                            <div class="text-[10px] text-green-700 whitespace-nowrap">dipublikasi {{ $r->diterapkan_pada->format('d/m/Y') }}</div>
                        @elseif($r->disetujui_beli_pada)
                            <div class="text-[10px] text-green-700 whitespace-nowrap">ACC {{ \Illuminate\Support\Carbon::parse($r->disetujui_beli_pada)->format('d/m/Y') }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-2 text-xs border-l border-gray-100">
                        @if($sesuai === true) Harga Beli Penyesuaian
                        @elseif($sesuai === false) Harga Beli Saat Ini
                        @elseif(! $p) Produk belum ketemu
                        @else -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $bolehReview ? 13 : 11 }}" class="px-3 py-8 text-center text-gray-400">{{ $batch ? 'Tidak ada data.' : 'Belum ada data. Import PDF dari percetakan terlebih dahulu.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
    <script>
        // header 2 baris: baris kedua menempel tepat di bawah baris pertama
        (function () {
            var t = document.getElementById('tabelBeli'); if (!t) return;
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
    Selisih = Harga Penyesuaian &minus; Harga Saat Ini. Penyesuaian (%) = (Harga Penyesuaian &minus; Harga Saat Ini) &divide; Harga Saat Ini.
    Harga Beli baru = harga penyesuaian pengajuan percetakan. Harga Jual dihitung otomatis, lihat rinciannya di menu Quotation &rarr; Jual.
    ACC Beli mengubah harga beli, ACC Jual mengubah harga jual; keduanya berdiri sendiri.
</p>
{{-- ===================== MODAL LIHAT SURAT & LAMPIRAN ===================== --}}
@if($dokumen->isNotEmpty())
<div id="modalSurat" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4" onclick="if(event.target===this)tutupSurat()">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl flex flex-col" style="height: 92vh;">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="font-semibold text-[#162749]" id="judulSurat">Surat Permohonan / Bukti</div>
                <div class="text-[11px] text-gray-400 truncate" id="namaSurat"></div>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a id="tabBaruSurat" href="#" target="_blank" class="text-xs text-[#E85D2A] underline">Buka di tab baru</a>
                <button type="button" onclick="tutupSurat()" class="text-gray-500 hover:text-gray-800 text-xl leading-none">&times;</button>
            </div>
        </div>
        <div id="tabSurat" class="px-4 py-2 border-b border-gray-100 flex flex-wrap gap-2 empty:hidden"></div>
        <div id="isiSurat" class="flex-1 min-h-0 bg-gray-100 overflow-auto rounded-b-2xl"></div>
    </div>
</div>
<script>
    (function () {
        var DOK = @json($dokumen);
        var aktif = 0;

        function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

        function tampil(i) {
            aktif = i;
            var d = DOK[i];
            document.getElementById('judulSurat').textContent = d.label;
            document.getElementById('namaSurat').textContent = d.nama;
            document.getElementById('tabBaruSurat').href = d.url;

            var isi = document.getElementById('isiSurat');
            if (d.ext === 'pdf') {
                isi.innerHTML = '<iframe title="' + esc(d.label) + '" class="w-full h-full" src="' + d.url + '#toolbar=0&navpanes=0&view=FitH"></iframe>';
            } else if (['jpg', 'jpeg', 'png'].indexOf(d.ext) !== -1) {
                isi.innerHTML = '<img src="' + d.url + '" alt="' + esc(d.label) + '" class="w-full h-auto">';
            } else {
                isi.innerHTML = '<div class="p-8 text-sm text-gray-500 text-center">File ' + esc(d.ext.toUpperCase()) +
                    ' tidak bisa ditampilkan langsung.<br><a href="' + d.url + '" class="text-[#E85D2A] underline">Unduh file</a></div>';
            }

            var tab = document.getElementById('tabSurat');
            tab.innerHTML = '';
            if (DOK.length > 1) {
                DOK.forEach(function (x, n) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = (n + 1) + '. ' + x.nama;
                    b.className = 'px-3 py-1 rounded-full text-xs border max-w-[16rem] truncate ' +
                        (n === i ? 'bg-[#162749] text-white border-[#162749]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50');
                    b.onclick = function () { tampil(n); };
                    tab.appendChild(b);
                });
            }
        }

        window.bukaSurat = function () {
            var m = document.getElementById('modalSurat');
            tampil(aktif);
            m.classList.remove('hidden'); m.classList.add('flex');
        };
        window.tutupSurat = function () {
            var m = document.getElementById('modalSurat');
            m.classList.add('hidden'); m.classList.remove('flex');
            document.getElementById('isiSurat').innerHTML = '';
        };
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') window.tutupSurat(); });
    })();
</script>
@endif

@if($bolehReview)
<script>
    (function () {
        // ---- Penghitung persentase: pratinjau di layar (tidak menyimpan apa pun) ----
        function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
        function pratinjau() {
            var persen = parseFloat(document.getElementById('persenInput').value);
            var bulat = parseInt(document.getElementById('persenBulat').value, 10) || 0;
            document.querySelectorAll('td.pratinjau').forEach(function (td) {
                var beli = parseFloat(td.dataset.beli);
                var sel = td.parentNode.querySelector('.selisih-pratinjau');
                if (isNaN(persen) || isNaN(beli)) {
                    td.textContent = '-';
                    if (sel) { sel.textContent = '-'; sel.className = 'px-3 py-2 text-right selisih-pratinjau text-gray-400'; }
                    return;
                }
                var baru = beli * (1 + persen / 100);
                baru = bulat > 0 ? Math.round(baru / bulat) * bulat : Math.round(baru * 100) / 100;
                td.textContent = rp(baru);
                if (sel) {
                    var d = baru - beli;
                    var pc = beli > 0 ? (d / beli * 100) : 0;
                    sel.textContent = (d > 0 ? '+' : (d < 0 ? '-' : '')) + Math.abs(Math.round(d)).toLocaleString('id-ID') + ' (' + (pc > 0 ? '+' : '') + pc.toFixed(2).replace('.', ',') + '%)';
                    sel.className = 'px-3 py-2 text-right selisih-pratinjau ' + (d > 0 ? 'text-red-700' : (d < 0 ? 'text-green-700' : 'text-gray-500'));
                }
            });
        }
        if (document.getElementById('persenInput')) ['persenInput', 'persenCakupan', 'persenBulat'].forEach(function (id) {
            var el = document.getElementById(id); if (el) { el.addEventListener('input', pratinjau); el.addEventListener('change', pratinjau); }
        });
        var bp = document.getElementById('btnPratinjau'); if (bp) bp.addEventListener('click', pratinjau);
        // PDF ikut pratinjau persentase bila persen diisi
        var lp = document.getElementById('linkPdf');
        if (lp && document.getElementById('persenInput')) {
            var hrefAsli = lp.getAttribute('href');
            lp.addEventListener('click', function () {
                var persen = document.getElementById('persenInput').value;
                var u = new URL(hrefAsli, window.location.origin);
                if (persen !== '') {
                    u.searchParams.set('persen', persen);
                    u.searchParams.set('bulat', document.getElementById('persenBulat').value);
                    u.searchParams.set('cakupan', document.getElementById('persenCakupan').value);
                }
                lp.setAttribute('href', u.toString());
                setTimeout(function () { lp.setAttribute('href', hrefAsli); }, 500);
            });
        }
        window.kirimPersen = function () {
            return confirm('Ganti kolom Harga Penyesuaian SEMUA produk dengan hasil hitungan persentase? (bisa dikembalikan ke harga dokumen)');
        };
    })();
</script>
@endif
@endsection

@if($batch->isMenunggu() && count($opsiProduk))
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
        var sels = document.querySelectorAll('select.selProduk');
        sels.forEach(function (sel) {
            var f = document.createDocumentFragment();
            opsi.forEach(function (o) { var op = document.createElement('option'); op.value = o.id; op.textContent = o.t; f.appendChild(op); });
            sel.appendChild(f);
        });
        var $ = window.jQuery;
        if (!$ || !$.fn.select2) { return; }   // select2 gagal dimuat: tetap dropdown biasa
        $('select.selProduk').each(function () {
            $(this).select2({
                width: '280px',
                dropdownAutoWidth: true,
                placeholder: 'Cari produk Master...',
                allowClear: false
            });
        });
    })();
</script>
@endpush
@endif
