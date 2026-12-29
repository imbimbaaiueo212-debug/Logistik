@extends('souvenir::publik.layout')

@section('title', $namaStokis)

@section('content')
@php
    $persen = $ringkas['qty'] > 0 ? (int) round($ringkas['diserahkan'] / $ringkas['qty'] * 100) : 0;
    $minTgl = now()->subDays($maksMundur)->toDateString();
    $maxTgl = now()->toDateString();
    $label  = ['belum' => 'Belum', 'sebagian' => 'Sebagian', 'selesai' => 'Selesai'];
    $warna  = ['belum' => 'bg-gray-100 text-gray-600', 'sebagian' => 'bg-amber-100 text-amber-800', 'selesai' => 'bg-emerald-100 text-emerald-800'];
@endphp
<div class="max-w-xl md:max-w-3xl lg:max-w-5xl mx-auto px-3 md:px-6 pt-4 md:pt-8 pb-32">
    {{-- Kepala --}}
    <div class="bg-white rounded-2xl shadow-card p-4">
        <div class="text-xs text-navy-950/50">{{ $akses->periode->nama }}</div>
        <h1 class="text-xl md:text-3xl font-semibold leading-tight mt-0.5">{{ $namaStokis }}</h1>
        <div class="mt-3 h-2.5 rounded-full bg-navy-950/10 overflow-hidden"><div class="h-full bg-emerald-500" style="width: {{ $persen }}%"></div></div>
        <div class="mt-2 grid grid-cols-3 text-center">
            <div><div class="text-lg md:text-2xl font-semibold">{{ $ringkas['unit'] }}</div><div class="text-[11px] text-navy-950/50">unit</div></div>
            <div><div class="text-lg md:text-2xl font-semibold text-emerald-700">{{ $ringkas['diserahkan'] }}<span class="text-sm text-navy-950/40">/{{ $ringkas['qty'] }}</span></div><div class="text-[11px] text-navy-950/50">souvenir diserahkan</div></div>
            <div><div class="text-lg md:text-2xl font-semibold">{{ $ringkas['selesai'] }}</div><div class="text-[11px] text-navy-950/50">unit selesai</div></div>
        </div>
    </div>

    @if(session('success'))
        <div class="mt-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3">
            <div>{{ session('success') }}</div>
            @if(session('batch_baru'))<a href="{{ route('souvenir.publik.bukti', [$token, session('batch_baru')]) }}" target="_blank" class="mt-2 inline-block font-semibold underline">Cetak bukti serah terima</a>@endif
        </div>
    @endif
    @if(session('error'))<div class="mt-3 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="mt-3 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    {{-- Cari --}}
    <div class="mt-3 sticky top-0 z-20 bg-canvas py-2">
        <input id="cariUnit" type="search" placeholder="Cari nama unit atau no cab..." class="w-full h-12 bg-white shadow-card rounded-2xl px-4 text-base border border-navy-950/10">
    </div>

    <div>
        <p class="text-xs text-navy-950/60 mt-3 px-1">Ketuk <b>Isi serah terima</b> pada unit yang mengambil souvenir. Setiap unit disimpan sendiri-sendiri, jadi tanggalnya boleh berbeda.</p>

        {{-- Daftar unit (kartu): tiap unit punya formulir dan tombol simpan sendiri --}}
        <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-3 items-start" id="daftarUnit">
            @foreach($items as $i)
                @php
                    $st = $i->status_serah;
                    $buka = in_array($i->id, array_map('intval', (array) old('item_ids', [])));
                @endphp
                <div id="u{{ $i->id }}" class="kartu-unit bg-white rounded-2xl shadow-card overflow-hidden {{ $st === 'selesai' ? 'opacity-75' : '' }}" data-cari="{{ mb_strtolower($i->nama_unit . ' ' . $i->no_cab) }}">
                    <div class="p-4 flex items-start gap-3">
                        <div class="w-7 text-sm text-navy-950/40 pt-0.5">{{ $loop->iteration }}</div>
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold leading-snug">{{ $i->nama_unit }}</div>
                            <div class="text-xs text-navy-950/50 mt-0.5">No Cab {{ $i->no_cab }}</div>
                            <div class="mt-2 flex items-center gap-2 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $warna[$st] }}">{{ $label[$st] }}</span>
                                <span class="text-xs text-navy-950/60">Souvenir {{ $i->qty }} &middot; diserahkan <b class="text-emerald-700">{{ $i->qty_diserahkan }}</b> &middot; sisa <b class="{{ $i->sisa ? 'text-amber-700' : 'text-gray-400' }}">{{ $i->sisa }}</b></span>
                            </div>
                            @if($i->tgl_serah_terakhir)<div class="text-[11px] text-navy-950/40 mt-1">Diserahkan {{ $i->tgl_serah_terakhir->format('d/m/Y') }}</div>@endif
                        </div>
                        @if($st === 'selesai')
                            <div class="text-emerald-600 text-2xl leading-none pt-1">&#10003;</div>
                        @endif
                    </div>

                    @if($i->sisa)
                        <div class="px-4 pb-4 {{ $buka ? 'hidden' : '' }} tombol-buka">
                            <button type="button" class="buka-form w-full h-12 rounded-xl bg-navy-700 active:bg-navy-800 text-white text-sm font-semibold" data-target="f{{ $i->id }}">Isi serah terima</button>
                        </div>

                        <form id="f{{ $i->id }}" method="POST" action="{{ route('souvenir.publik.serah', $token) }}" class="detail-unit {{ $buka ? '' : 'hidden' }} border-t border-emerald-100 bg-emerald-50/70 p-4 space-y-3" data-id="{{ $i->id }}" data-nama="{{ $i->nama_unit }}" data-tombol="u{{ $i->id }}">
                            @csrf
                            <input type="hidden" name="item_ids[]" value="{{ $i->id }}">
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs text-navy-950/60 mb-1">Jumlah (tetap)</label>
                                    <input type="number" value="{{ $i->sisa }}" readonly tabindex="-1" class="w-full h-12 border border-navy-950/10 rounded-xl px-2 text-center text-base bg-gray-100 text-navy-950/60 cursor-not-allowed pointer-events-none">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-xs text-navy-950/60 mb-1">Tanggal terima <span class="text-red-600">*</span></label>
                                    <input type="date" name="tgl[{{ $i->id }}]" value="{{ old('tgl.' . $i->id, $maxTgl) }}" min="{{ $minTgl }}" max="{{ $maxTgl }}" required class="f-tgl w-full h-12 border border-navy-950/15 rounded-xl px-3 text-base bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs text-navy-950/60 mb-1">Diterima oleh <span class="text-red-600">*</span></label>
                                <input name="penerima[{{ $i->id }}]" value="{{ old('penerima.' . $i->id) }}" maxlength="150" placeholder="Nama penerima" required class="f-penerima w-full h-12 border border-navy-950/15 rounded-xl px-3 text-base bg-white">
                            </div>
                            <div>
                                <label class="block text-xs text-navy-950/60 mb-1">PIC Stokis <span class="text-red-600">*</span></label>
                                <input name="pic[{{ $i->id }}]" value="{{ old('pic.' . $i->id) }}" maxlength="150" placeholder="Nama PIC Stokis" required class="f-pic w-full h-12 border border-navy-950/15 rounded-xl px-3 text-base bg-white">
                            </div>
                            <div>
                                <label class="block text-xs text-navy-950/60 mb-1">Foto bukti <span class="text-red-600">*</span></label>
                                <input type="hidden" name="foto[{{ $i->id }}]" value="" class="f-foto">
                                <input type="file" accept="image/*" class="foto-file hidden">
                                <img class="foto-prev w-full h-14 object-cover border border-navy-950/15 rounded-xl bg-white mb-2 hidden" alt="">
                                <button type="button" class="foto-buka w-full h-12 border border-navy-950/15 bg-white rounded-xl text-sm font-semibold">Ambil foto</button>
                            </div>
                            <div class="flex gap-3 pt-1">
                                <button type="button" class="tutup-form h-12 px-5 rounded-xl border border-navy-950/15 bg-white text-sm font-semibold" data-target="f{{ $i->id }}">Batal</button>
                                <button class="flex-1 h-12 rounded-xl bg-emerald-600 active:bg-emerald-700 text-white text-base font-semibold" onclick="return simpanUnit(this.form)">Simpan</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
        <div id="kosongCari" class="hidden text-center text-sm text-navy-950/50 py-8">Tidak ada unit yang cocok.</div>
    </div>

    <p class="text-xs text-navy-950/40 mt-6 text-center">Halaman ini khusus {{ $namaStokis }}. Jangan bagikan link ke pihak lain.</p>
</div>

<script>
    // Pencarian cepat: kartu yang tidak cocok disembunyikan
    document.getElementById('cariUnit').addEventListener('input', function () {
        var k = this.value.trim().toLowerCase(), ada = 0;
        document.querySelectorAll('#daftarUnit .kartu-unit').forEach(function (el) {
            var cocok = !k || el.dataset.cari.indexOf(k) !== -1;
            el.style.display = cocok ? '' : 'none';
            if (cocok) { ada++; }
        });
        document.getElementById('kosongCari').classList.toggle('hidden', ada > 0);
    });

    // Buka / tutup formulir per unit
    function bukaTutup(id, buka) {
        var f = document.getElementById(id), kartu = f.closest('.kartu-unit'), tb = kartu.querySelector('.tombol-buka');
        f.classList.toggle('hidden', !buka);
        if (tb) { tb.classList.toggle('hidden', buka); }
        if (buka) { var p = f.querySelector('.f-penerima'); if (p && !p.value) { p.focus({ preventScroll: true }); } }
    }
    document.querySelectorAll('.buka-form').forEach(function (b) { b.addEventListener('click', function () { bukaTutup(b.dataset.target, true); }); });
    document.querySelectorAll('.tutup-form').forEach(function (b) { b.addEventListener('click', function () { bukaTutup(b.dataset.target, false); }); });

    // Nama PIC Stokis diingat di perangkat ini supaya tidak mengetik berulang
    (function () {
        var kunci = 'souvenir_pic_stokis', simpan = '';
        try { simpan = localStorage.getItem(kunci) || ''; } catch (e) {}
        document.querySelectorAll('.f-pic').forEach(function (el) {
            if (!el.value && simpan) { el.value = simpan; }
            el.addEventListener('input', function () { try { localStorage.setItem(kunci, el.value); } catch (e) {} });
        });
    })();

    // Simpan satu unit
    function simpanUnit(form) {
        var cek = [
            ['.f-tgl', 'Tanggal terima'],
            ['.f-penerima', 'Diterima oleh'],
            ['.f-pic', 'PIC Stokis'],
            ['.f-foto', 'Foto bukti']
        ], kosong = [], pertama = null;
        cek.forEach(function (c) {
            var el = form.querySelector(c[0]), nilai = (el.value || '').trim();
            var tampil = c[0] === '.f-foto' ? form.querySelector('.foto-buka') : el;
            var salah = !nilai || (c[0] === '.f-tgl' && !el.validity.valid);
            tampil.classList.toggle('border-red-500', salah);
            tampil.classList.toggle('border-navy-950/15', !salah);
            if (salah) { kosong.push(c[1]); if (!pertama) { pertama = tampil; } }
        });
        if (kosong.length) {
            alert('Lengkapi dulu: ' + kosong.join(', ') + '.');
            pertama.focus();
            return false;
        }
        var nama = form.dataset.nama || 'unit ini';
        return confirm('Simpan serah terima ' + nama + ' tanggal ' + form.querySelector('.f-tgl').value + '?');
    }
</script>
@include('souvenir::_serah-media')
@endsection
