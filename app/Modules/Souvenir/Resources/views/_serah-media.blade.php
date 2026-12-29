<div id="ttdModal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-card p-5 w-full max-w-lg">
        <div class="font-semibold text-navy-950">Tanda tangan penerima</div>
        <div id="ttdNama" class="text-xs text-navy-950/60 mb-2"></div>
        <canvas id="ttdCanvas" width="640" height="240" class="w-full border border-dashed border-navy-950/30 rounded-xl bg-white touch-none" style="touch-action:none;cursor:crosshair"></canvas>
        <div class="text-[11px] text-navy-950/50 mt-1">Tanda tangan dengan mouse atau jari di kotak di atas.</div>
        <div class="mt-3 flex gap-2 justify-end">
            <button type="button" id="ttdHapus" class="border border-navy-950/15 rounded-xl px-4 py-2 text-sm">Hapus</button>
            <button type="button" id="ttdBatal" class="border border-navy-950/15 rounded-xl px-4 py-2 text-sm">Batal</button>
            <button type="button" id="ttdSimpan" class="bg-navy-700 text-white rounded-xl px-4 py-2 text-sm font-semibold">Simpan</button>
        </div>
    </div>
</div>

<div id="fotoPilih" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center p-3">
    <div class="bg-white rounded-2xl shadow-card p-4 w-full max-w-sm">
        <div class="font-semibold text-navy-950 mb-1">Foto bukti</div>
        <div id="fotoPilihNama" class="text-xs text-navy-950/60 mb-3"></div>
        <button type="button" id="fotoPilihKamera" class="w-full h-12 mb-2 rounded-xl bg-navy-700 text-white text-sm font-semibold">Ambil foto</button>
        <button type="button" id="fotoPilihGaleri" class="w-full h-12 mb-2 rounded-xl border border-navy-950/15 bg-white text-sm font-semibold">Pilih dari galeri</button>
        <button type="button" id="fotoPilihBatal" class="w-full h-11 rounded-xl text-sm text-navy-950/60">Batal</button>
    </div>
</div>

<script>
    (function () {
        var pilihAktif = null;
        var layarSentuh = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
        // ---- Foto bukti: ambil dari kamera/galeri, perkecil (maks 1024 px, JPEG) lalu simpan di field tersembunyi
        document.querySelectorAll('.foto-buka').forEach(function (btn) {
            var row = btn.closest('.detail-unit'), fileKamera = row.querySelector('.foto-file'), fileGaleri = fileKamera;
            var info = row.querySelector('.foto-prev');

            if (layarSentuh) {
                // HP / tablet: satu tombol "Foto", lalu muncul dua pilihan: Ambil foto (kamera) atau Galeri
                fileKamera.setAttribute('capture', 'environment');
                fileGaleri = fileKamera.cloneNode(false);
                fileGaleri.removeAttribute('capture');
                fileKamera.parentNode.insertBefore(fileGaleri, fileKamera.nextSibling);
                btn.textContent = 'Foto';
                btn.addEventListener('click', function () {
                    pilihAktif = { kamera: fileKamera, galeri: fileGaleri };
                    document.getElementById('fotoPilihNama').textContent = row.dataset.nama || '';
                    document.getElementById('fotoPilih').classList.remove('hidden');
                });
            } else {
                // Komputer: jendela pilih file untuk upload
                fileKamera.removeAttribute('capture');
                btn.textContent = 'Upload foto';
                btn.addEventListener('click', function () { fileKamera.click(); });
            }

            // Tombol hapus foto (muncul setelah ada foto)
            var btnHapus = document.createElement('button');
            btnHapus.type = 'button';
            btnHapus.className = 'hidden mt-2 w-full h-10 rounded-xl border border-red-200 bg-white text-red-600 text-sm font-semibold';
            btnHapus.textContent = 'Hapus foto';
            (layarSentuh ? btn : btn).parentNode.appendChild(btnHapus);
            var teksAwal = btn.textContent;
            btnHapus.addEventListener('click', function () {
                row.querySelector('.f-foto').value = '';
                info.src = ''; info.classList.add('hidden');
                fileKamera.value = ''; if (fileGaleri !== fileKamera) { fileGaleri.value = ''; }
                btn.textContent = teksAwal;
                btnHapus.classList.add('hidden');
            });

            function proses(file) {
                var f = file.files && file.files[0];
                if (!f) { return; }
                var rd = new FileReader();
                rd.onload = function () {
                    var im = new Image();
                    im.onload = function () {
                        var sk = Math.min(1, 1024 / Math.max(im.width, im.height)), c = document.createElement('canvas');
                        c.width = Math.round(im.width * sk); c.height = Math.round(im.height * sk);
                        c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
                        var d = c.toDataURL('image/jpeg', 0.6);
                        row.querySelector('.f-foto').value = d;
                        info.src = d; info.classList.remove('hidden');
                        btn.textContent = 'Ganti foto';
                        btnHapus.classList.remove('hidden');
                    };
                    im.onerror = function () { alert('File bukan gambar yang bisa dibaca.'); };
                    im.src = rd.result;
                };
                rd.readAsDataURL(f);
            }
            fileKamera.addEventListener('change', function () { proses(fileKamera); });
            if (fileGaleri !== fileKamera) { fileGaleri.addEventListener('change', function () { proses(fileGaleri); }); }
        });

        var kotakPilih = document.getElementById('fotoPilih');
        function tutupPilih() { kotakPilih.classList.add('hidden'); }
        document.getElementById('fotoPilihKamera').addEventListener('click', function () { var p = pilihAktif; tutupPilih(); if (p) { p.kamera.click(); } });
        document.getElementById('fotoPilihGaleri').addEventListener('click', function () { var p = pilihAktif; tutupPilih(); if (p) { p.galeri.click(); } });
        document.getElementById('fotoPilihBatal').addEventListener('click', tutupPilih);
        kotakPilih.addEventListener('click', function (e) { if (e.target === kotakPilih) { tutupPilih(); } });

        // ---- Tanda tangan (kanvas)
        var modal = document.getElementById('ttdModal'), cv = document.getElementById('ttdCanvas'), ctx = cv.getContext('2d');
        var aktif = null, menggambar = false, adaGoresan = false;
        function bersih() { ctx.clearRect(0, 0, cv.width, cv.height); ctx.lineWidth = 3; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#111'; adaGoresan = false; }
        function titik(e) { var r = cv.getBoundingClientRect(); return { x: (e.clientX - r.left) * cv.width / r.width, y: (e.clientY - r.top) * cv.height / r.height }; }
        cv.addEventListener('pointerdown', function (e) { menggambar = true; adaGoresan = true; var p = titik(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(p.x + 0.1, p.y + 0.1); ctx.stroke(); cv.setPointerCapture(e.pointerId); e.preventDefault(); });
        cv.addEventListener('pointermove', function (e) { if (!menggambar) { return; } var p = titik(e); ctx.lineTo(p.x, p.y); ctx.stroke(); e.preventDefault(); });
        ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (n) { cv.addEventListener(n, function () { menggambar = false; }); });

        document.querySelectorAll('.ttd-buka').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var row = btn.closest('.detail-unit'); aktif = row;
                document.getElementById('ttdNama').textContent = row.dataset.nama || '';
                bersih();
                var lama = row.querySelector('.f-ttd').value;
                if (lama) { var im = new Image(); im.onload = function () { ctx.drawImage(im, 0, 0, cv.width, cv.height); adaGoresan = true; }; im.src = lama; }
                modal.classList.remove('hidden');
            });
        });
        document.getElementById('ttdHapus').addEventListener('click', bersih);
        document.getElementById('ttdBatal').addEventListener('click', function () { modal.classList.add('hidden'); aktif = null; });
        document.getElementById('ttdSimpan').addEventListener('click', function () {
            if (!aktif) { return; }
            var f = aktif.querySelector('.f-ttd'), im = aktif.querySelector('.ttd-prev'), tb = aktif.querySelector('.ttd-buka');
            if (!adaGoresan) { f.value = ''; im.classList.add('hidden'); tb.textContent = 'Tanda tangan'; }
            else {
                // perkecil supaya ringan dikirim (320x120)
                var kecil = document.createElement('canvas'); kecil.width = 320; kecil.height = 120;
                kecil.getContext('2d').drawImage(cv, 0, 0, 320, 120);
                f.value = kecil.toDataURL('image/png'); im.src = f.value; im.classList.remove('hidden'); tb.textContent = 'Ulangi';
            }
            modal.classList.add('hidden'); aktif = null;
        });
    })();
</script>
