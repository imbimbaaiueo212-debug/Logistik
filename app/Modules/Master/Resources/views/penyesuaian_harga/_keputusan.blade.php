{{-- Keputusan ✓ / ✗ per produk: filter, isi cepat, dan SATU tombol submit.
     Butuh: $aksi (URL), $tahap ('Beli' | 'Jual'), $bolehPilih, $adaFilter, $urlReset --}}
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 px-4 py-3 mb-4 {{ $bolehPilih ? 'border-l-4 border-l-green-600' : '' }}" id="panelKeputusan">
    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Tampilkan keputusan</label>
            <select id="filterKeputusan" class="border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white">
                <option value="" data-label="Semua">Semua</option>
                <option value="acc" data-label="Di-ACC ✓">Di-ACC ✓</option>
                <option value="tolak" data-label="Ditolak ✗">Ditolak ✗</option>
                <option value="kosong" data-label="Belum dipilih">Belum dipilih</option>
            </select>
        </div>
        @if($bolehPilih)
            <button type="button" data-isi="acc" class="border border-green-600 text-green-700 px-3 py-2 rounded-xl text-sm">✓ semua yang tampil</button>
            <button type="button" data-isi="tolak" class="border border-red-500 text-red-600 px-3 py-2 rounded-xl text-sm">✗ semua yang tampil</button>
            <button type="button" data-isi="" class="border border-gray-300 text-gray-600 px-3 py-2 rounded-xl text-sm">Kosongkan</button>
        @endif
    </div>

    @if($bolehPilih)
        <div class="text-xs text-gray-600 mt-3 mb-2">
            Pilih <b class="text-green-700">✓</b> (ACC) atau <b class="text-red-600">✗</b> (tolak) di kolom Penyesuaian, lalu submit sekali. Klik lagi untuk membatalkan pilihan. Semua produk yang punya tombol harus dipilih.
        </div>
        @if($adaFilter)
            <div class="text-xs bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-3 py-2">
                Filter kelompok/nama sedang aktif, jadi belum bisa submit.
                <a href="{{ $urlReset }}" class="underline font-medium">Reset filter</a> dulu, baru pilih dan submit.
            </div>
        @else
            <form method="POST" id="formSetujui" action="{{ $aksi }}" enctype="multipart/form-data" data-tahap="{{ $tahap }}" class="flex flex-wrap items-end gap-2">
                @csrf
                @if($errors->has('tanggal_acc') || $errors->has('bukti_acc') || $errors->has('keputusan'))
                    <div class="w-full text-xs text-red-600">{{ $errors->first('keputusan') ?: ($errors->first('tanggal_acc') ?: $errors->first('bukti_acc')) }}</div>
                @endif
                <div>
                    <label class="block text-[11px] text-gray-500 mb-0.5">Tanggal ACC <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_acc" value="{{ old('tanggal_acc') }}" required max="{{ now()->format('Y-m-d') }}" class="border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white">
                </div>
                <div>
                    <label class="block text-[11px] text-gray-500 mb-0.5">Bukti ACC bertanda tangan (belum wajib)</label>
                    <input type="file" name="bukti_acc" accept=".pdf,.jpg,.jpeg,.png" class="border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white">
                </div>
                <input type="text" name="catatan" value="{{ old('catatan') }}" placeholder="Catatan / alasan (opsional)" maxlength="500" class="border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white">
                <button class="bg-green-600 text-white px-5 py-2 rounded-xl text-sm font-medium">Submit Keputusan {{ $tahap }} (<span id="jmlAcc">0</span> ✓ · <span id="jmlTolak">0</span> ✗ · <span id="jmlKosong">0</span> belum)</button>
            </form>
        @endif
    @endif
</div>

<style>
    .kep { display: inline-flex; gap: 6px; }
    .kep label { position: relative; cursor: pointer; }
    .kep input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .kep span { display: inline-block; width: 32px; height: 32px; line-height: 30px; text-align: center; border: 1px solid #d1d5db; border-radius: 8px; color: #9ca3af; font-size: 17px; background: #fff; }
    .kep input:checked + span.ya { background: #16a34a; border-color: #16a34a; color: #fff; }
    .kep input:checked + span.tdk { background: #dc2626; border-color: #dc2626; color: #fff; }
    .kep input:focus-visible + span { outline: 2px solid #162749; outline-offset: 1px; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var baris = Array.prototype.slice.call(document.querySelectorAll('tr[data-kep]'));
        var filter = document.getElementById('filterKeputusan');
        var form = document.getElementById('formSetujui');

        function nilai(tr) {
            if (!tr.querySelector('.kep')) return tr.dataset.kep;           // sudah tersimpan
            var c = tr.querySelector('.kep input:checked');
            return c ? c.value : '';
        }
        function hitung() {
            var n = { acc: 0, tolak: 0, kosong: 0 }, pilih = { acc: 0, tolak: 0, kosong: 0 };
            baris.forEach(function (tr) {
                var v = nilai(tr) || 'kosong';
                n[v]++;
                if (tr.querySelector('.kep')) pilih[v]++;
            });
            Array.prototype.forEach.call(filter.options, function (o) {
                o.textContent = o.dataset.label + ' (' + (o.value ? n[o.value] : baris.length) + ')';
            });
            [['jmlAcc', 'acc'], ['jmlTolak', 'tolak'], ['jmlKosong', 'kosong']].forEach(function (x) {
                var el = document.getElementById(x[0]); if (el) el.textContent = pilih[x[1]];
            });
            return pilih;
        }
        function saring() {
            var mau = filter.value;
            baris.forEach(function (tr) {
                tr.style.display = !mau || (nilai(tr) || 'kosong') === mau ? '' : 'none';
            });
            // judul kelompok ikut hilang bila tidak ada baris yang tampil
            document.querySelectorAll('tr.baris-grup').forEach(function (g) {
                var tr = g.nextElementSibling, ada = false;
                while (tr && !tr.classList.contains('baris-grup')) {
                    if (tr.style.display !== 'none') { ada = true; break; }
                    tr = tr.nextElementSibling;
                }
                g.style.display = ada ? '' : 'none';
            });
        }

        filter.addEventListener('change', saring);
        // klik tombol yang sudah terpilih sekali lagi = pilihan dilepas
        var tombol = Array.prototype.slice.call(document.querySelectorAll('.kep input'));
        function catat() { tombol.forEach(function (i) { i.dataset.dipilih = i.checked ? '1' : ''; }); }
        tombol.forEach(function (i) {
            i.addEventListener('click', function () {
                if (i.dataset.dipilih === '1') i.checked = false;
                catat(); hitung();
            });
        });
        catat();
        document.querySelectorAll('[data-isi]').forEach(function (b) {
            b.addEventListener('click', function () {
                var v = b.dataset.isi;
                baris.forEach(function (tr) {
                    if (tr.style.display === 'none') return;
                    tr.querySelectorAll('.kep input').forEach(function (i) { i.checked = i.value === v; });
                });
                catat(); hitung(); saring();
            });
        });
        if (form) form.addEventListener('submit', function (e) {
            var p = hitung();
            if (p.kosong > 0) {
                e.preventDefault();
                filter.value = 'kosong'; saring();
                alert('Masih ' + p.kosong + ' produk belum dipilih ✓ atau ✗. Yang belum dipilih sekarang ditampilkan di tabel.');
                return;
            }
            if (p.acc + p.tolak === 0) { e.preventDefault(); alert('Tidak ada produk yang perlu diputuskan.'); return; }
            var efek = form.dataset.tahap === 'Beli'
                ? 'Harga beli yang di-ACC langsung masuk ke Master Product.'
                : 'Harga jual yang di-ACC langsung dipublikasikan ke Master Product. Harga beli tidak berubah.';
            if (!confirm(form.dataset.tahap + ': ' + p.acc + ' produk di-ACC, ' + p.tolak + ' ditolak. ' + efek + ' Lanjutkan?')) e.preventDefault();
        });
        hitung();
    });
</script>
