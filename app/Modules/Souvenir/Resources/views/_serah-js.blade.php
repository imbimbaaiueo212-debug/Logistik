@include('souvenir::_serah-media')

<script>
    (function () {
        var boxes = function () { return Array.prototype.slice.call(document.querySelectorAll('.cek:not(:disabled)')); };
        var detail = function (id) { return document.getElementById('d' + id); };

        function terapkan(box) {
            var row = detail(box.dataset.id);
            if (!row) { return; }
            row.classList.toggle('hidden', !box.checked);
            row.querySelectorAll('input').forEach(function (el) { el.disabled = !box.checked; });
        }
        function hitung() { document.getElementById('jmlPilih').textContent = boxes().filter(function (b) { return b.checked; }).length; }

        boxes().forEach(function (b) { b.addEventListener('change', function () { terapkan(b); hitung(); }); terapkan(b); });

        document.getElementById('massTerapkan').addEventListener('click', function () {
            var tgl = document.getElementById('massTgl').value, nama = document.getElementById('massPenerima').value;
            boxes().filter(function (b) { return b.checked; }).forEach(function (b) {
                var r = detail(b.dataset.id); if (!r) { return; }
                if (tgl) { r.querySelector('.f-tgl').value = tgl; }
                if (nama) { r.querySelector('.f-penerima').value = nama; }
            });
        });

        window.cekPilih = function () {
            var dipilih = boxes().filter(function (b) { return b.checked; });
            if (!dipilih.length) { alert('Pilih minimal satu unit.'); return false; }
            var kosong = dipilih.filter(function (b) { var r = detail(b.dataset.id); return r && (!r.querySelector('.f-tgl').value || !r.querySelector('.f-penerima').value.trim()); });
            if (kosong.length) { alert('Tanggal terima dan nama penerima wajib diisi untuk setiap unit yang dicentang (' + kosong.length + ' unit belum lengkap).'); return false; }
            var tanpaTtd = dipilih.filter(function (b) { var r = detail(b.dataset.id); return r && !r.querySelector('.f-ttd').value; }).length;
            var tanpaFoto = dipilih.filter(function (b) { var r = detail(b.dataset.id); return r && !r.querySelector('.f-foto').value; }).length;
            var cat = [];
            if (tanpaTtd) { cat.push(tanpaTtd + ' unit tanpa tanda tangan'); }
            if (tanpaFoto) { cat.push(tanpaFoto + ' unit tanpa foto'); }
            return confirm('Catat serah terima untuk ' + dipilih.length + ' unit' + (cat.length ? ' (' + cat.join(', ') + ')' : '') + '?');
        };
        hitung();

    })();
</script>
