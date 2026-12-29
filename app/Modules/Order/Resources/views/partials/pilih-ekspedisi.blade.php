{{-- Pilihan RA Ekspedisi: Diambil / Dikirim (JNE, TIKI, Lion Parcel). Dipakai halaman "printed". --}}
<div id="modalEkspedisi" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5">
        <h3 class="text-lg font-semibold mb-1">RA Ekspedisi</h3>
        <p class="text-sm text-gray-500 mb-4">Pilih jenis pengiriman yang mau dicetak.</p>

        <div class="grid grid-cols-2 gap-3 mb-3">
            <button type="button" data-jenis="ambil" class="eksJenis border-2 border-gray-200 rounded-xl py-3 text-sm font-medium">Diambil</button>
            <button type="button" data-jenis="kirim" class="eksJenis border-2 border-gray-200 rounded-xl py-3 text-sm font-medium">Dikirim</button>
        </div>

        <div id="eksKurirBox" class="hidden mb-3">
            <div class="text-xs text-gray-500 mb-2">Pilih ekspedisi:</div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" data-kurir="jne" class="eksKurir border-2 border-gray-200 rounded-xl py-2 text-sm font-medium">JNE</button>
                <button type="button" data-kurir="tiki" class="eksKurir border-2 border-gray-200 rounded-xl py-2 text-sm font-medium">TIKI</button>
                <button type="button" data-kurir="lion" class="eksKurir border-2 border-gray-200 rounded-xl py-2 text-sm font-medium">LION PARCEL</button>
                <button type="button" data-kurir="lain" class="eksKurir border-2 border-gray-200 rounded-xl py-2 text-sm font-medium">LAINNYA / BELUM ADA KURIR</button>
            </div>
        </div>

        <div id="eksInfo" class="text-xs text-gray-500 mb-3 min-h-[1rem]"></div>

        <div class="flex gap-3">
            <button type="button" id="eksBatal" class="flex-1 bg-gray-500 text-white py-2 rounded-xl text-sm">Batal</button>
            <button type="button" id="eksCetak" class="flex-1 bg-purple-600 text-white py-2 rounded-xl text-sm font-medium">Cetak</button>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('modalEkspedisi');
    var box = null, cb = null, jenis = null, kurir = null;

    function cocokDengan(tr, j, k) {
        var t = (tr.dataset.pengiriman || '').toLowerCase();
        var diambil = t.indexOf('diambil') !== -1 || t.indexOf('ambil') !== -1;
        if (j === 'ambil') return diambil;
        if (diambil) return false;
        if (k === 'lain') return !(t.indexOf('jne') !== -1 || t.indexOf('tiki') !== -1 || t.indexOf('lion') !== -1);
        return t.indexOf(k) !== -1;
    }

    function cocok(tr) { return cocokDengan(tr, jenis, kurir); }

    function barisAktif() {
        return Array.from(box.querySelectorAll('tr[data-id]:not(.kat-hidden)'));
    }

    // Sembunyikan pilihan yang tidak punya data (mis. JNE bila tidak ada order JNE pada tampilan ini)
    function sembunyikanKosong() {
        var baris = barisAktif();
        var jumlah = { ambil: 0, kirim: 0, jne: 0, tiki: 0, lion: 0, lain: 0 };
        baris.forEach(function (tr) {
            if (cocokDengan(tr, 'ambil')) { jumlah.ambil++; return; }
            ['jne', 'tiki', 'lion', 'lain'].forEach(function (k) {
                if (cocokDengan(tr, 'kirim', k)) { jumlah[k]++; jumlah.kirim++; }
            });
        });
        document.querySelectorAll('.eksJenis').forEach(function (b) {
            b.classList.toggle('hidden', jumlah[b.dataset.jenis] === 0);
        });
        document.querySelectorAll('.eksKurir').forEach(function (b) {
            b.classList.toggle('hidden', jumlah[b.dataset.kurir] === 0);
        });
        var kosong = jumlah.ambil === 0 && jumlah.kirim === 0;
        document.getElementById('eksInfo').textContent = kosong ? 'Tidak ada data pengiriman pada tampilan ini.' : '';
        return jumlah;
    }

    function ids() {
        if (!jenis || (jenis === 'kirim' && !kurir)) return [];
        // baris yang disembunyikan filter Kategori (Modul / Majalah / Sertifikat) tidak ikut dicetak
        return barisAktif().filter(cocok).map(function (r) { return r.dataset.id; });
    }

    function segarkan() {
        document.querySelectorAll('.eksJenis').forEach(function (b) {
            b.classList.toggle('border-purple-600', b.dataset.jenis === jenis);
            b.classList.toggle('bg-purple-50', b.dataset.jenis === jenis);
        });
        document.getElementById('eksKurirBox').classList.toggle('hidden', jenis !== 'kirim');
        document.querySelectorAll('.eksKurir').forEach(function (b) {
            b.classList.toggle('border-purple-600', b.dataset.kurir === kurir);
            b.classList.toggle('bg-purple-50', b.dataset.kurir === kurir);
        });
        var info = document.getElementById('eksInfo');
        if (!jenis || (jenis === 'kirim' && !kurir)) { return; }
        info.textContent = ids().length + ' data akan dicetak.';
    }

    document.querySelectorAll('.eksJenis').forEach(function (b) {
        b.addEventListener('click', function () { jenis = b.dataset.jenis; kurir = null; segarkan(); });
    });
    document.querySelectorAll('.eksKurir').forEach(function (b) {
        b.addEventListener('click', function () { kurir = b.dataset.kurir; segarkan(); });
    });
    document.getElementById('eksBatal').addEventListener('click', function () { modal.classList.add('hidden'); });
    document.getElementById('eksCetak').addEventListener('click', function () {
        if (!jenis) { alert('Pilih Diambil atau Dikirim dulu.'); return; }
        if (jenis === 'kirim' && !kurir) { alert('Pilih ekspedisi: JNE, TIKI, Lion Parcel atau Lainnya.'); return; }
        var hasil = ids();
        if (hasil.length === 0) { alert('Tidak ada data dengan pilihan itu pada tanggal ini.'); return; }
        modal.classList.add('hidden');
        cb(hasil.join(','));
    });

    window.pilihEkspedisi = function (kontainer, callback) {
        box = kontainer; cb = callback; jenis = null; kurir = null;
        var jumlah = sembunyikanKosong();
        segarkan();
        // hanya satu jenis yang tersedia: langsung terpilih
        if (jumlah.ambil > 0 && jumlah.kirim === 0) { jenis = 'ambil'; segarkan(); }
        else if (jumlah.kirim > 0 && jumlah.ambil === 0) {
            jenis = 'kirim'; segarkan();
            var tersedia = ['jne', 'tiki', 'lion', 'lain'].filter(function (k) { return jumlah[k] > 0; });
            if (tersedia.length === 1) { kurir = tersedia[0]; segarkan(); }
        }
        modal.classList.remove('hidden');
    };
})();
</script>
