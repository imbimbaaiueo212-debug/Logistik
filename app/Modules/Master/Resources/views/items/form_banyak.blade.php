@extends('layouts.panel')

@section('title', !empty($supplier) ? 'Tambah Produk Baru' : 'Tambah Item')

@section('content')
@php
    $buktiWadah = \App\Modules\Master\Models\Item::buktiWadah();
    $jumlahBlok = max(1, is_array(old('items')) ? count(old('items')) : 1);
    $urutan = is_array(old('items')) ? array_keys(old('items')) : [0];
@endphp
<div class="bg-white rounded-2xl shadow p-8 max-w-4xl mx-auto">
    <h2 class="text-2xl font-semibold mb-1">{{ !empty($supplier) ? 'Tambah Produk Baru' : 'Tambah Item' }}</h2>
    @if(!empty($supplier))
        <p class="text-sm text-gray-500 mb-6">Produk baru untuk <b>{{ $supplier->nama_supplier }}</b>. Bisa lebih dari satu: klik <b>Tambah Item</b> di bagian bawah. Semua didaftarkan ke supplier ini dan menunggu persetujuan admin.</p>
    @else
        <p class="text-sm text-gray-500 mb-6">Bisa menambah banyak Item sekaligus dengan <b>satu</b> file bukti: klik <b>Tambah Item</b> di bagian bawah. Semua Item menunggu persetujuan admin sebelum masuk Rekap Produk Master.</p>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <form action="{{ route('items.store') }}" method="POST" enctype="multipart/form-data" id="form-banyak">
        @csrf
        <input type="hidden" name="kembali" value="{{ old('kembali', url()->previous()) }}">
        <div class="space-y-6">
            @if(\App\Modules\Master\Models\Item::wadahAktif() || \App\Modules\Master\Models\Item::buktiAktif())
            <div class="rounded-xl border-2 border-amber-300 bg-amber-50/60 p-5">
                <label class="block text-sm font-medium mb-1">Upload Bukti <span class="text-red-600">*</span> <span class="text-gray-400 font-normal">(satu file untuk semua Item di bawah; PDF/JPG/PNG, maks 5 MB)</span></label>
                <input type="file" name="bukti" id="bukti_file" accept=".pdf,.jpg,.jpeg,.png" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 bg-white">
                <small id="bukti_info" class="block mt-1 text-gray-600"></small>
                <div id="bukti_notif" class="hidden mt-2 p-3 bg-red-50 border border-red-300 text-red-700 rounded-xl text-sm"></div>
            </div>
            @endif

            <div id="daftar-blok" class="space-y-6">
                @foreach($urutan as $n => $idx)
                    @include('master::items._blok', ['idx' => $idx, 'no' => $n + 1, 'opsi' => $opsi, 'supplier' => $supplier ?? null, 'daftarSupplier' => $daftarSupplier ?? []])
                @endforeach
            </div>

            <button type="button" id="tambah-blok" class="w-full border-2 border-dashed border-blue-400 text-blue-600 hover:bg-blue-50 py-3 rounded-xl font-medium">+ Tambah Item</button>
        </div>

        <div class="mt-8 flex gap-4">
            <button type="submit" class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-3 rounded-lg font-medium">Simpan <span id="jml-simpan"></span></button>
            <a href="{{ !empty($supplier) ? route('supplier-product.index', ['supplier' => $supplier->id]) : route('items.index') }}" class="flex-1 bg-gray-300 hover:bg-gray-400 text-center py-3 rounded-lg font-medium">Batal</a>
        </div>
    </form>

    {{-- pilihan dropdown dipakai bersama semua blok --}}
    <datalist id="opsi-jenis">@foreach($opsi['jenis'] as $v)<option value="{{ $v }}">@endforeach</datalist>
    <datalist id="opsi-kategori">@foreach($opsi['kategori'] as $v)<option value="{{ $v }}">@endforeach</datalist>
    <datalist id="opsi-sub">@foreach($opsi['sub_kategori'] as $v)<option value="{{ $v }}">@endforeach</datalist>
    <datalist id="opsi-satuan">@foreach($opsi['satuan'] as $v)<option value="{{ $v }}">@endforeach</datalist>
    <datalist id="opsi-satuan-jual">@foreach($opsi['satuan_jual'] as $v)<option value="{{ $v }}">@endforeach</datalist>

    <template id="tpl-blok">
        @include('master::items._blok', ['idx' => '__IDX__', 'no' => 2, 'opsi' => $opsi, 'supplier' => $supplier ?? null, 'daftarSupplier' => $daftarSupplier ?? []])
    </template>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const wadah = @json($buktiWadah);
    const daftar = document.getElementById('daftar-blok'), tpl = document.getElementById('tpl-blok');
    const file = document.getElementById('bukti_file'), info = document.getElementById('bukti_info');
    let counter = {{ (int) (max($urutan) + 1) }};

    const q = (blok, sel) => blok.querySelector(sel);

    // --- per blok: berat paket + saran Satuan Jual
    function hitung(blok) {
        const x = parseFloat(q(blok, '.f-berat').value) || 0, y = parseFloat(q(blok, '.f-isi-jual').value) || 0;
        q(blok, '.f-berat-paket').value = (x > 0 && y > 0) ? parseFloat((x * y).toFixed(4)) + ' kg' : '';
    }
    function pasang(blok) {
        const sj = q(blok, '.f-satuan-jual'), sp = q(blok, '.f-satuan'), isi = q(blok, '.f-isi-jual');
        const otomatis = v => ['', 'Satuan', 'Paket', sp.value.trim()].includes(v.trim());
        let manual = !otomatis(sj.value);
        sj.addEventListener('input', () => { manual = !otomatis(sj.value); });
        const saran = () => { if (!manual) { const y = parseFloat(isi.value) || 0; if (y > 0) sj.value = y > 1 ? 'Paket' : (sp.value.trim() || 'Satuan'); } };
        sp.addEventListener('input', saran);
        isi.addEventListener('input', () => { hitung(blok); saran(); });
        q(blok, '.f-berat').addEventListener('input', () => hitung(blok));
        q(blok, '.f-tgl').addEventListener('input', cekBukti);
        q(blok, '.f-tgl').addEventListener('change', cekBukti);
        q(blok, '.blok-hapus').addEventListener('click', () => { blok.remove(); nomori(); cekBukti(); });
        hitung(blok);
        blok.querySelectorAll('.rumus-jual').forEach(b => window.hitungRumusJual && window.hitungRumusJual(b));
    }
    function nomori() {
        const semua = daftar.querySelectorAll('.blok-item');
        semua.forEach((b, i) => { q(b, '.blok-no').textContent = i + 1; q(b, '.blok-hapus').style.display = semua.length > 1 ? '' : 'none'; });
        document.getElementById('jml-simpan').textContent = semua.length > 1 ? '(' + semua.length + ' Item)' : '';
    }

    // --- satu bukti untuk semua Item: wajib bila ada Tanggal Rilis yang wadahnya belum punya bukti
    function cekBukti() {
        if (!file) return;
        const tanggal = Array.from(daftar.querySelectorAll('.f-tgl')).map(i => i.value).filter(Boolean);
        const unik = Array.from(new Set(tanggal));
        const belum = unik.filter(t => !wadah[t]);
        file.required = false;
        file.dataset.wajib = (belum.length > 0 || unik.length === 0) ? '1' : '0';
        const fmt = t => t.split('-').reverse().join('/');
        if (!unik.length) { info.textContent = 'Isi Tanggal Rilis dulu. Satu bukti berlaku untuk semua Item dengan Tanggal Rilis yang sama.'; info.className = 'block mt-1 text-gray-600'; }
        else if (belum.length) { info.textContent = 'WAJIB upload satu file bukti: wadah ' + belum.map(fmt).join(', ') + ' belum punya bukti. File yang sama berlaku untuk semua Item di form ini.'; info.className = 'block mt-1 text-red-600'; }
        else { info.textContent = 'Semua wadah tanggal ini sudah punya bukti. Tidak perlu upload lagi; upload hanya untuk mengganti.'; info.className = 'block mt-1 text-green-700'; }
    }

    if (file) {
        const notif = document.getElementById('bukti_notif');
        file.addEventListener('change', function () { notif.classList.add('hidden'); });
        file.closest('form').addEventListener('submit', function (e) {
            cekBukti();
            if (file.dataset.wajib === '1' && !file.files.length) {
                e.preventDefault();
                notif.textContent = 'Belum bisa disimpan: bukti harga beli belum ada. Isi Tanggal Rilis tiap Item, lalu upload satu file bukti (PDF/JPG/PNG).';
                notif.classList.remove('hidden');
                notif.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    daftar.querySelectorAll('.blok-item').forEach(pasang);
    document.getElementById('tambah-blok').addEventListener('click', function () {
        const terakhir = daftar.querySelector('.blok-item:last-child');
        const wrap = document.createElement('div');
        wrap.innerHTML = tpl.innerHTML.replace(/__IDX__/g, counter++);
        const blok = wrap.firstElementChild;
        // Tanggal Rilis ikut Item sebelumnya (biasanya satu wadah); bagian lain kosong
        if (terakhir) { q(blok, '.f-tgl').value = q(terakhir, '.f-tgl').value; }
        daftar.appendChild(blok);
        pasang(blok); nomori(); cekBukti();
        blok.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const pertama = blok.querySelector('input[type=text]'); if (pertama) pertama.focus({ preventScroll: true });
    });
    nomori(); cekBukti();
});
</script>
@endsection
