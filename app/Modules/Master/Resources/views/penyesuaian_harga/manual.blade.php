@extends('layouts.panel')

@section('title', 'Input Manual Perubahan Harga')

@section('content')
@include('partials.page-header', [
    'title'     => 'Input Manual Perubahan Harga',
    'subtitle'  => 'Pilih supplier, lalu isi harga beli untuk produk supplier itu: perubahan harga produk yang sudah ada maupun harga pertama produk baru. Setelah disimpan, alurnya sama: ACC Beli, ACC Jual, baru harga di Master Product berubah.',
    'back'      => route('penyesuaian-harga.index'),
    'backLabel' => 'Kembali',
    'secondary' => ['url' => route('penyesuaian-harga.create'), 'label' => 'Import dari file'],
])

@include('partials.flash')

@php
    $inp  = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $card = 'bg-white rounded-2xl shadow-sm border border-gray-100';
@endphp

@if($punyaMenunggu)
    <div class="mb-3 text-sm bg-blue-50 border border-blue-200 text-blue-800 rounded-xl px-3 py-2">
        Info: RA <b>{{ $batchMenunggu->no_ra ?: '#' . $batchMenunggu->id }}</b> ({{ $batchMenunggu->labelStatus() }}) masih menunggu ACC.
        Input manual ini akan menjadi RA tersendiri dan di-ACC terpisah.
        <a class="underline font-semibold" href="{{ route('penyesuaian-harga.index') }}">Lihat daftar RA</a>.
    </div>
@endif
@if($errors->any())
    <div class="mb-3 text-sm bg-red-50 border border-red-200 text-red-700 rounded-xl px-3 py-2">
        @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
@endif

<form method="POST" action="{{ route('penyesuaian-harga.manual.simpan') }}" enctype="multipart/form-data" id="formManual">
@csrf

{{-- ============ 1. INFO ============ --}}
<div class="{{ $card }} p-4 mb-4">
    <h3 class="font-semibold text-[#162749] mb-3">1. Info perubahan</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Supplier <span class="text-red-600">*</span></label>
            <select name="supplier_id" id="fSupplier" required class="{{ $inp }} w-full">
                <option value="">-- Pilih supplier --</option>
                @foreach($suppliers as $sp)
                    <option value="{{ $sp->id }}" @selected((string) old('supplier_id', $supplierAwal ?: '') === (string) $sp->id)>{{ $sp->nama_supplier }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Berlaku mulai <span class="text-red-600">*</span></label>
            <input type="date" name="berlaku_mulai" value="{{ old('berlaku_mulai') }}" required class="{{ $inp }} w-full">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Judul (opsional)</label>
            <input type="text" name="judul" value="{{ old('judul') }}" maxlength="150" class="{{ $inp }} w-full" placeholder="kosong = otomatis, mis. Perubahan Harga Januari 2026">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Nomor surat (opsional)</label>
            <input type="text" name="nomor_surat" value="{{ old('nomor_surat') }}" maxlength="100" placeholder="kosong = otomatis, mis. 002/BEJ/HB/XII/2026" class="{{ $inp }} w-full">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Tanggal surat (opsional)</label>
            <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat') }}" class="{{ $inp }} w-full">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Catatan / alasan</label>
            <input type="text" name="catatan" value="{{ old('catatan') }}" maxlength="1000" class="{{ $inp }} w-full">
        </div>
    </div>
    <div class="mt-3">
        <label class="block text-xs font-medium text-gray-600 mb-1">Bukti / lampiran (opsional, boleh beberapa file)</label>
        <input type="file" name="lampiran[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="{{ $inp }} w-full">
    </div>
</div>

{{-- ============ 2. PILIH PRODUK ============ --}}
<div class="{{ $card }} p-4 mb-4">
    <h3 class="font-semibold text-[#162749] mb-3">2. Pilih produk &amp; isi harga beli baru</h3>

    <div class="grid grid-cols-1 md:grid-cols-5 gap-3 mb-3">
        <div>
            <label class="block text-xs text-gray-600 mb-1">Kategori</label>
            <select id="fKategori" class="{{ $inp }} w-full"><option value="">Semua</option></select>
        </div>
        <div>
            <label class="block text-xs text-gray-600 mb-1">Jenis</label>
            <select id="fJenis" class="{{ $inp }} w-full"><option value="">Semua</option></select>
        </div>
        <div>
            <label class="block text-xs text-gray-600 mb-1">Harga beli sekarang (persis, boleh per satuan)</label>
            <input type="number" id="fBeli" min="0" step="any" class="{{ $inp }} w-full" placeholder="mis. 2850">
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs text-gray-600 mb-1">Cari nama produk</label>
            <input type="text" id="fCari" class="{{ $inp }} w-full" placeholder="ketik nama produk">
        </div>
    </div>

    {{-- Ubah sekaligus --}}
    <div class="bg-orange-50 border border-orange-200 rounded-xl p-3 mb-3">
        <div class="text-xs font-semibold text-[#162749] mb-2">Ubah sekaligus untuk produk yang dicentang</div>
        <div class="flex flex-wrap items-end gap-2">
            <div>
                <label class="block text-[11px] text-gray-600 mb-0.5">Cara</label>
                <select id="bMode" class="{{ $inp }}">
                    <option value="set">Ganti jadi harga paket (Rp)</option>
                    <option value="setsat">Ganti jadi harga per satuan (Rp)</option>
                    <option value="plus">Tambah / kurangi (Rp)</option>
                    <option value="pct">Naik / turun (%)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] text-gray-600 mb-0.5">Nilai</label>
                <input type="number" id="bNilai" step="any" class="{{ $inp }} w-36" placeholder="mis. 2950">
            </div>
            <button type="button" id="bTerapkan" class="bg-[#162749] text-white px-4 py-2 rounded-xl text-sm">Terapkan ke yang dicentang</button>
            <button type="button" id="bKosongkan" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-xl text-sm bg-white">Kosongkan harga baru</button>
        </div>
        <p class="text-[11px] text-gray-500 mt-2">
            Contoh: filter Kategori <b>Majalah</b> (InterVio dan Reguler ikut tampil bila Jenis dibiarkan Semua), centang semua, pilih <b>Ganti jadi harga per satuan</b> = 2950, klik Terapkan.
            Harga di Master Product dicatat per paket (harga satuan &times; isi); pilihan per satuan otomatis dikalikan isi.
            Atau <b>Tambah / kurangi</b> = 100 (isi minus untuk menurunkan). Harga di kolom "Harga beli baru" juga bisa diketik per produk.
            Harga yang dibulatkan ke angka bulat.
        </p>
    </div>

    <div class="flex items-center justify-between text-xs text-gray-600 mb-2">
        <div><span id="infoTampil">0</span> produk tampil &middot; <span id="infoPilih">0</span> dicentang &middot; <b class="text-[#E85D2A]"><span id="infoUbah">0</span> produk akan diubah</b></div>
    </div>

    <div class="overflow-auto border border-gray-100 rounded-xl" style="max-height: 480px;">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs sticky top-0">
                <tr>
                    <th class="px-3 py-2 w-10"><input type="checkbox" id="cekSemua" title="Centang semua yang tampil"></th>
                    <th class="px-3 py-2 text-left">Produk</th>
                    <th class="px-3 py-2 text-left">Kategori</th>
                    <th class="px-3 py-2 text-left">Jenis</th>
                    <th class="px-3 py-2 text-right">Isi</th>
                    <th class="px-3 py-2 text-right">Harga beli sekarang<br><span class="font-normal text-gray-400">(per paket / per satuan)</span></th>
                    <th class="px-3 py-2 text-right w-40">Harga beli baru</th>
                    <th class="px-3 py-2 text-right">Selisih</th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>
    <div id="hidden"></div>
</div>

<div class="flex items-center gap-3 mb-8">
    <button class="bg-[#E85D2A] text-white px-5 py-2.5 rounded-xl text-sm">Simpan &amp; Tampilkan</button>
    <span class="text-xs text-gray-500">Harga di Master Product baru berubah / terisi setelah ACC Beli dan ACC Jual.</span>
</div>
</form>

<script>
(function () {
    var PRODUK = @json($produk);
    var LAMA   = @json(old('items', []));
    var baru = {};          // id -> harga baru (angka) atau undefined
    var pilih = {};         // id -> true bila dicentang
    LAMA.forEach(function (it) { if (it && it.product_id) baru[it.product_id] = parseFloat(it.harga_baru); });

    var $ = function (id) { return document.getElementById(id); };
    var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
    var tbody = $('tbody');

    // Produk yang tampil dibatasi pada supplier yang dipilih (relasi dari halaman Produk Supplier).
    // Supplier belum dipilih = daftar kosong, supaya tidak salah memilih produk supplier lain.
    function dasar() {
        var s = parseInt($('fSupplier').value, 10);
        if (!s) return [];
        return PRODUK.filter(function (p) { return p.sup.indexOf(s) !== -1; });
    }
    function isiKategori() {
        var sel = $('fKategori'), lama = sel.value;
        sel.innerHTML = '<option value="">Semua</option>';
        Array.from(new Set(dasar().map(function (p) { return p.kategori; }))).sort().forEach(function (v) {
            var o = document.createElement('option'); o.value = v; o.textContent = v; sel.appendChild(o);
        });
        sel.value = Array.from(sel.options).some(function (o) { return o.value === lama; }) ? lama : '';
    }
    function isiJenis() {
        var sel = $('fJenis'), lama = sel.value, k = $('fKategori').value;
        sel.innerHTML = '<option value="">Semua</option>';
        var nilai = Array.from(new Set(dasar().filter(function (p) { return !k || p.kategori === k; }).map(function (p) { return p.jenis; }))).sort();
        nilai.forEach(function (v) { var o = document.createElement('option'); o.value = v; o.textContent = v; sel.appendChild(o); });
        sel.value = nilai.indexOf(lama) !== -1 ? lama : '';
    }
    isiKategori(); isiJenis();
    $('fKategori').addEventListener('change', isiJenis);
    $('fSupplier').addEventListener('change', function () { pilih = {}; isiKategori(); isiJenis(); gambar(); });

    function tampil() {
        var k = $('fKategori').value, j = $('fJenis').value, b = $('fBeli').value, c = $('fCari').value.toLowerCase().trim();
        return dasar().filter(function (p) {
            return (!k || p.kategori === k) && (!j || p.jenis === j)
                && (b === '' || Math.round(p.beli) === Math.round(parseFloat(b)) || Math.round(p.beli / p.isi) === Math.round(parseFloat(b)))
                && (!c || p.nama.toLowerCase().indexOf(c) !== -1);
        });
    }

    function hitungInfo() {
        var tp = tampil();
        $('infoTampil').textContent = tp.length;
        $('infoPilih').textContent = Object.keys(pilih).filter(function (i) { return pilih[i]; }).length;
        $('infoUbah').textContent = Object.keys(baru).filter(function (i) { return isFinite(baru[i]); }).length;
        $('cekSemua').checked = tp.length > 0 && tp.every(function (p) { return pilih[p.id]; });
    }

    function selisihHtml(p) {
        var v = baru[p.id];
        if (v === undefined || !isFinite(v)) return '<span class="text-gray-300">-</span>';
        if (!p.punya) return '<span class="text-emerald-700 font-semibold">harga pertama</span>';
        var d = v - p.beli;
        if (Math.round(d) === 0) return '<span class="text-gray-500">sama</span>';
        return d > 0 ? '<span class="text-green-700 font-semibold">&#9650; +' + Math.round(d).toLocaleString('id-ID') + '</span>'
                     : '<span class="text-red-600 font-semibold">&#9660; ' + Math.round(d).toLocaleString('id-ID') + '</span>';
    }

    function gambar() {
        var tp = tampil(), h = '';
        tp.forEach(function (p) {
            var v = baru[p.id];
            h += '<tr class="border-t border-gray-100" data-id="' + p.id + '">'
              + '<td class="px-3 py-1.5 text-center"><input type="checkbox" class="cek" ' + (pilih[p.id] ? 'checked' : '') + '></td>'
              + '<td class="px-3 py-1.5">' + esc(p.nama) + '</td>'
              + '<td class="px-3 py-1.5 text-gray-600">' + esc(p.kategori) + '</td>'
              + '<td class="px-3 py-1.5 text-gray-600">' + esc(p.jenis) + '</td>'
              + '<td class="px-3 py-1.5 text-right text-gray-500">' + p.isi + '</td>'
              + '<td class="px-3 py-1.5 text-right">' + (p.punya ? rp(p.beli) + (p.isi > 1 ? '<div class="text-[11px] text-gray-400">' + rp(p.beli / p.isi) + ' / satuan</div>' : '') : '<span class="text-gray-400">Belum ada harga</span><div class="text-[11px] text-emerald-600">produk baru</div>') + '</td>'
              + '<td class="px-3 py-1.5 text-right"><input type="number" min="0" step="any" class="baru border border-gray-300 rounded-lg px-2 py-1 text-sm w-32 text-right" value="' + (v !== undefined && isFinite(v) ? v : '') + '"></td>'
              + '<td class="px-3 py-1.5 text-right sel">' + selisihHtml(p) + '</td></tr>';
        });
        tbody.innerHTML = h || '<tr><td colspan="8" class="px-3 py-6 text-center text-gray-400">' + (parseInt($('fSupplier').value, 10) ? 'Tidak ada produk supplier ini yang cocok dengan filter. Produk baru dibuat dari menu Suplier &rsaquo; Produk Supplier.' : 'Pilih supplier dulu pada bagian 1, lalu produk supplier itu tampil di sini.') + '</td></tr>';
        hitungInfo();
    }
    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }

    ['fKategori', 'fJenis', 'fBeli', 'fCari'].forEach(function (id) { $(id).addEventListener('input', gambar); });

    tbody.addEventListener('change', function (e) {
        var tr = e.target.closest('tr'); if (!tr) return;
        var id = +tr.dataset.id;
        if (e.target.classList.contains('cek')) { pilih[id] = e.target.checked; hitungInfo(); }
    });
    tbody.addEventListener('input', function (e) {
        if (!e.target.classList.contains('baru')) return;
        var tr = e.target.closest('tr'), id = +tr.dataset.id;
        var v = parseFloat(e.target.value);
        if (isFinite(v) && v >= 0) baru[id] = Math.round(v); else delete baru[id];
        var p = PRODUK.find(function (x) { return x.id === id; });
        tr.querySelector('.sel').innerHTML = selisihHtml(p);
        hitungInfo();
    });
    $('cekSemua').addEventListener('change', function (e) {
        tampil().forEach(function (p) { pilih[p.id] = e.target.checked; });
        gambar();
    });

    $('bTerapkan').addEventListener('click', function () {
        var nilai = parseFloat($('bNilai').value), mode = $('bMode').value;
        if (!isFinite(nilai)) { alert('Isi nilai dulu.'); return; }
        var dipilih = PRODUK.filter(function (p) { return pilih[p.id]; });
        if (!dipilih.length) { alert('Centang dulu produk yang mau diubah.'); return; }
        dipilih.forEach(function (p) {
            var v = mode === 'set' ? nilai : mode === 'setsat' ? nilai * p.isi : mode === 'plus' ? p.beli + nilai : p.beli * (1 + nilai / 100);
            v = Math.round(v);
            if (v < 0) v = 0;
            baru[p.id] = v;
        });
        gambar();
    });
    $('bKosongkan').addEventListener('click', function () {
        PRODUK.forEach(function (p) { if (pilih[p.id]) delete baru[p.id]; });
        gambar();
    });

    // Kirim hanya produk yang harga barunya terisi dan berbeda dari harga sekarang
    $('formManual').addEventListener('submit', function (e) {
        var box = $('hidden'); box.innerHTML = '';
        var n = 0;
        PRODUK.forEach(function (p) {
            var v = baru[p.id];
            if (v === undefined || !isFinite(v) || Math.round(v) === Math.round(p.beli)) return;
            if (!p.punya && v <= 0) return;   // produk baru wajib diberi harga lebih dari 0
            ['product_id', 'harga_baru'].forEach(function (k) {
                var i = document.createElement('input'); i.type = 'hidden';
                i.name = 'items[' + n + '][' + k + ']'; i.value = k === 'product_id' ? p.id : v; box.appendChild(i);
            });
            n++;
        });
        if (n === 0) { e.preventDefault(); alert('Belum ada produk dengan harga baru yang berbeda dari harga sekarang.'); }
    });

    gambar();
})();
</script>
@endsection
