@if(auth()->check() && auth()->user()->isAdmin())
<script>
(function () {
    const URL_PROSES  = "{{ route('penjualan.status-sync.proses') }}";
    const URL_MASSAL  = "{{ route('penjualan.status-sync.proses-semua') }}";
    const URL_DAFTAR  = "{{ route('penjualan.status-sync.daftar') }}";
    const URL_BATALKAN = "{{ route('penjualan.status-sync.batalkan') }}";
    const URL_EXPORT  = "{{ route('penjualan.status-sync.export') }}";
    const URL_IMPORT  = "{{ route('penjualan.status-sync.import') }}";
    const TOKEN = "{{ csrf_token() }}";

    function kirim(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': TOKEN, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body),
        }).then(r => r.json().then(j => ({ ok: r.ok, data: j })).catch(() => ({ ok: false, data: { ok: false, message: 'Server membalas error (' + r.status + '). Pastikan file terbaru terpasang dan php artisan migrate sudah dijalankan.' } })))
          .catch(() => ({ ok: false, data: { ok: false, message: 'Koneksi terputus.' } }));
    }

    function hasil(r) {
        if (!r.ok || !r.data || !r.data.ok) {
            alert((r.data && r.data.message) || 'Gagal memproses. Pastikan php artisan migrate sudah dijalankan.');
            return;
        }
        let pesan = 'Berhasil! ' + r.data.diproses + ' order diubah dan langsung berlaku di rekap.';
        if (r.data.ditolak && r.data.ditolak.length) {
            pesan += '\nTidak diproses:\n' + r.data.ditolak.join('\n');
        }
        alert(pesan);
        location.reload();
    }

    const catatan = () => (document.getElementById('sync-catatan') || {}).value || '';
    const dipilih = () => Array.from(document.querySelectorAll('.cb-sync:checked')).map(e => e.value);
    const tombol = document.getElementById('btn-proses-terpilih');
    const jml = document.getElementById('sync-jml');

    function segarkan() {
        const n = dipilih().length;
        if (jml) jml.textContent = n;
        if (tombol) tombol.disabled = n === 0;
    }

    document.addEventListener('change', function (e) {
        if (e.target.classList && e.target.classList.contains('cb-sync')) segarkan();
        if (e.target.id === 'cb-sync-semua') {
            document.querySelectorAll('.cb-sync').forEach(c => { c.checked = e.target.checked; });
            segarkan();
        }
    });

    document.addEventListener('click', function (e) {
        const t = e.target;
        if (t.classList && t.classList.contains('btn-proses-sync')) {
            if (!confirm('Ubah order ' + t.dataset.id + ' menjadi Processing?\n(Langsung masuk rekap. Status biMBA Shop tidak berubah.)')) return;
            kirim(URL_PROSES, { ids: [t.dataset.id], catatan: catatan() }).then(hasil);
        }
        if (t.classList && t.classList.contains('btn-batal-sync')) {
            if (!confirm('Kembalikan order ' + t.dataset.id + ' ke Menunggu admin?')) return;
            kirim(URL_BATALKAN, { ids: [t.dataset.id] }).then(hasil);
        }
        if (t.id === 'btn-proses-terpilih') {
            const ids = dipilih();
            if (!ids.length) return;
            if (!confirm('Ubah ' + ids.length + ' order menjadi Processing?\n(Langsung masuk rekap. Status biMBA Shop tidak berubah.)')) return;
            kirim(URL_PROSES, { ids: ids, catatan: catatan() }).then(hasil);
        }
    });
    // ---- popup tinjau per bulan ----
    const $ = id => document.getElementById(id);
    let dataTj = [], adaPerubahan = false;
    const LBL = { diubah_admin: 'Sudah diubah admin', proses: 'Processing', selesai: 'Completed', menunggu: 'Menunggu', menunggu_admin: 'Menunggu admin', batal: 'Cancelled', belum_dihitung: 'Belum dihitung' };

    // baris dicentang: kolom Status Sync menjadi dropdown (Processing / Completed); tidak dicentang: kembali jadi teks
    function aturSyncSel(cb) {
        const td = cb.closest('tr').querySelector('.tj-sync');
        if (!td) return;
        if (cb.checked) {
            td.innerHTML = '';
            const sel = document.createElement('select');
            sel.className = 'tj-tujuan border rounded px-2 py-1 text-sm';
            [['proses', 'Processing'], ['selesai', 'Completed'], ['batal', 'Cancelled']].forEach(o => {
                const op = document.createElement('option'); op.value = o[0]; op.textContent = o[1]; sel.appendChild(op);
            });
            td.appendChild(sel);
            if (['proses', 'selesai', 'batal'].includes(td.dataset.sync)) sel.value = td.dataset.sync;
        } else {
            td.textContent = td.dataset.teks;
        }
    }
    function jmlTj() {
        const n = document.querySelectorAll('.tj-cb:checked').length;
        $('tj-jml').textContent = n;
        $('tj-bulk-jml').textContent = n;
        $('tj-bulk').classList.toggle('hidden', n === 0);
        $('tj-bulk').classList.toggle('flex', n > 0);
        $('tj-batalkan').classList.toggle('hidden', $('tj-tampil').value !== 'diubah_admin');
        $('tj-batch-wrap').classList.toggle('hidden', $('tj-tampil').value !== 'diubah_admin');
        $('tj-simpan').disabled = n === 0;
    }
    function gambarTj() {
        const f = $('tj-shop').value;
        const isi = $('tj-isi');
        isi.innerHTML = '';
        const bt = $('tj-batch').value;
        const baris = dataTj.filter(r => (!f || r.shop === f) && (!bt || (r.disetujui && (r.oleh + ' | ' + r.waktu) === bt)));
        if (!baris.length) {
            isi.innerHTML = '<tr><td colspan="' + (LOGISTIK_TJ ? 9 : 8) + '" class="px-3 py-6 text-center text-gray-400">Tidak ada order.</td></tr>';
            jmlTj();
            return;
        }
        baris.forEach(r => {
            const tr = document.createElement('tr');
            tr.className = 'border-b';
            const c0 = document.createElement('td'); c0.className = 'px-3 py-1.5';
            if (r.bisa) { const cb = document.createElement('input'); cb.type = 'checkbox'; cb.className = 'tj-cb w-4 h-4'; cb.value = r.id; c0.appendChild(cb); }
            tr.appendChild(c0);
            (LOGISTIK_TJ ? [r.id, r.tgl, r.sumber, r.nama || '-', r.shop || '-', r.metode || '-', r.kasdana || '-'] : [r.id, r.tgl, r.sumber, r.shop || '-', r.metode || '-', r.kasdana || '-']).forEach(v => {
                const td = document.createElement('td'); td.className = 'px-3 py-1.5'; td.textContent = v; tr.appendChild(td);
            });
            const tdSync = document.createElement('td'); tdSync.className = 'px-3 py-1.5 tj-sync'; tdSync.dataset.id = r.id;
            const ket = (r.oleh || 'admin') + (r.waktu ? ', ' + r.waktu : '');
            if (r.disetujui) tdSync.dataset.teks = (LBL[r.tujuan] || r.tujuan) + ' (diubah ' + ket + ')';
            else tdSync.dataset.teks = LBL[r.sync] || r.sync || 'Belum dihitung';
            tdSync.dataset.sync = r.disetujui ? r.tujuan : r.sync;
            tdSync.textContent = tdSync.dataset.teks;
            tr.appendChild(tdSync);
            isi.appendChild(tr);
        });
        jmlTj();
    }
    // parameter filter popup (dipakai export)
    function paramTj() {
        const q = new URLSearchParams({ tampil: $('tj-tampil').value, halaman: $('modal-tinjau').dataset.halaman });
        if ($('tj-dari').value && $('tj-sampai').value) {
            q.set('dari', $('tj-dari').value);
            q.set('sampai', $('tj-sampai').value);
        } else if ($('tj-bulan').value) {
            q.set('bulan', $('tj-bulan').value);
        } else {
            return null;
        }
        if ($('tj-shop').value) { q.set('status_shop', $('tj-shop').value); }
        if ($('tj-sumber').value) { q.set('sumber', $('tj-sumber').value); }
        return q;
    }
    $('tj-export').addEventListener('click', function () {
        const q = paramTj();
        if (!q) { $('tj-info').textContent = 'Pilih bulan atau isi tanggal dari dan sampai.'; return; }
        window.location.href = URL_EXPORT + '?' + q;
    });
    $('tj-sumber').addEventListener('change', function () { $('tj-muat').click(); });
    $('tj-import').addEventListener('click', function () { $('tj-file').value = ''; $('tj-file').click(); });
    $('tj-file').addEventListener('change', function () {
        const f = this.files[0];
        if (!f) { return; }
        if (!confirm('Import Status Sync dari file "' + f.name + '"?\nBaris yang kolom Status Sync Baru-nya terisi langsung berubah dan masuk rekap.')) { return; }
        const fd = new FormData();
        fd.append('file', f);
        fd.append('catatan', $('tj-catatan').value || '');
        $('tj-info').textContent = 'Mengimport...';
        fetch(URL_IMPORT, { method: 'POST', headers: { 'X-CSRF-TOKEN': TOKEN, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd })
            .then(r => r.json().then(j => ({ ok: r.ok, data: j })).catch(() => ({ ok: false, data: { message: 'Server membalas error (' + r.status + ').' } })))
            .then(r => {
                $('tj-info').textContent = '';
                if (!r.ok || !r.data.ok) {
                    const err = r.data && r.data.errors ? Object.values(r.data.errors).flat().join('\n') : '';
                    alert((r.data && r.data.message) || err || 'Import gagal.');
                    return;
                }
                let pesan = 'Berhasil! ' + r.data.diubah + ' order diubah, ' + r.data.dikembalikan + ' dikembalikan ke Menunggu admin.';
                if (r.data.dilewati) {
                    pesan += '\n\n' + r.data.dilewati + ' baris dilewati:\n' + r.data.contoh.join('\n') + (r.data.dilewati > r.data.contoh.length ? '\n...' : '');
                }
                if (r.data.abaikan) {
                    pesan += '\n\n(' + r.data.abaikan + ' baris di kolom Status Sync Sekarang tidak diproses: itu status asli dari biMBA Shop/Kasdana, bukan perubahan admin.)';
                }
                if (!r.data.diubah && !r.data.dikembalikan && !r.data.dilewati) {
                    pesan += '\n\nDiagnosa: ' + r.data.terbaca + ' baris data terbaca, ' + r.data.terisi + ' baris terisi di kolom "' + r.data.judul + '".'
                        + (r.data.terisi ? '\nContoh isi: ' + r.data.contohIsi.join(', ') : '\nKolom Status Sync Baru kosong semua di file ini. Isi kolom tersebut (bukan kolom Status Sync Sekarang), simpan, lalu import lagi.');
                    alert(pesan);
                    return;
                }
                alert(pesan);
                location.reload();
            })
            .catch(() => { $('tj-info').textContent = ''; alert('Koneksi terputus saat import.'); });
    });

    const LOGISTIK_TJ = $('modal-tinjau').dataset.halaman === 'logistik';

    function muatTj(preCek, tujuanAwal) {
        $('tj-info').textContent = 'Memuat...';
        // tanggal dikosongkan: pakai satu bulan penuh dari pemilih bulan
        const q = new URLSearchParams({ tampil: $('tj-tampil').value, halaman: $('modal-tinjau').dataset.halaman });
        if ($('tj-sumber').value) { q.set('sumber', $('tj-sumber').value); }
        if ($('tj-dari').value && $('tj-sampai').value) {
            q.set('dari', $('tj-dari').value);
            q.set('sampai', $('tj-sampai').value);
        } else if ($('tj-bulan').value) {
            q.set('bulan', $('tj-bulan').value);
        } else {
            $('tj-info').textContent = 'Pilih bulan atau isi tanggal dari dan sampai.';
            return;
        }
        fetch(URL_DAFTAR + '?' + q, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json().then(j => ({ ok: r.ok, data: j })))
            .then(r => {
                if (!r.ok || !r.data.ok) { $('tj-info').textContent = 'Gagal memuat.'; return; }
                dataTj = r.data.baris;
                const sel = $('tj-shop'), lama = sel.value;
                sel.innerHTML = '<option value="">Semua status Shop</option>';
                Array.from(new Set(dataTj.map(x => x.shop))).sort().forEach(v => {
                    const o = document.createElement('option'); o.value = v; o.textContent = v || '(kosong)'; sel.appendChild(o);
                });
                sel.value = lama;
                // pilihan "kelompok perubahan" (admin + menit simpan) supaya salah simpan massal bisa dikembalikan sekaligus
                const sb = $('tj-batch'), lamaB = sb.value, hitungB = {};
                dataTj.filter(x => x.disetujui).forEach(x => { const k = x.oleh + ' | ' + x.waktu; hitungB[k] = (hitungB[k] || 0) + 1; });
                sb.innerHTML = '<option value="">Semua perubahan</option>';
                Object.keys(hitungB).sort().reverse().forEach(k => {
                    const o = document.createElement('option'); o.value = k; o.textContent = k + ' (' + hitungB[k] + ' order)'; sb.appendChild(o);
                });
                sb.value = hitungB[lamaB] ? lamaB : '';
                $('tj-ringkas').textContent = 'Bulan ini: ' + Object.keys(r.data.ringkas).map(k => (LBL[k] || k) + ' ' + r.data.ringkas[k]).join(' · ')
                    + ' | Ditampilkan: ' + r.data.total + (r.data.total > dataTj.length ? ' (dibatasi 3.000 baris, simpan lalu muat lagi)' : '');
                $('tj-info').textContent = '';
                $('tj-semua').checked = false;
                gambarTj();
                if (preCek === true) {
                    document.querySelectorAll('.tj-cb').forEach(c => { c.checked = true; aturSyncSel(c); });
                    document.querySelectorAll('.tj-tujuan').forEach(x => { x.value = tujuanAwal || 'proses'; });
                    $('tj-semua').checked = document.querySelectorAll('.tj-cb').length > 0;
                    jmlTj();
                }
            }).catch(() => { $('tj-info').textContent = 'Gagal memuat.'; });
    }
    async function simpanTj() {
        const ids = Array.from(document.querySelectorAll('.tj-cb:checked')).map(e => e.value);
        if (!ids.length) return;
        const pilih = Array.from(document.querySelectorAll('.tj-tujuan')).map(x => x.value);
        const hit = v => pilih.filter(x => x === v).length;
        if (!confirm('Simpan ' + ids.length + ' order: ' + hit('proses') + ' Processing, ' + hit('selesai') + ' Completed, ' + hit('batal') + ' Cancelled?\n\nLangsung berlaku dan masuk rekap.\n(Status biMBA Shop tidak berubah.)')) return;
        $('tj-simpan').disabled = true;
        let ok = 0;
        for (let i = 0; i < ids.length; i += 500) {
            const potong = ids.slice(i, i + 500), tujuan = {};
            potong.forEach(id => {
                const sel = document.querySelector('.tj-sync[data-id="' + id + '"] .tj-tujuan');
                tujuan[id] = sel ? sel.value : 'proses';
            });
            const r = await kirim(URL_PROSES, { ids: potong, tujuan: tujuan, catatan: $('tj-catatan').value || null });
            if (!r.ok || !r.data.ok) { alert((r.data && r.data.message) || 'Gagal menyimpan.'); break; }
            ok += r.data.diproses;
            $('tj-info').textContent = ok + ' / ' + ids.length + ' disimpan...';
        }
        if (ok) adaPerubahan = true;
        $('tj-info').textContent = ok + ' order disimpan.';
        if (ok) alert('Berhasil! ' + ok + ' order disimpan dan langsung berlaku di rekap.');
        muatTj();
    }
    function tutupTj() {
        $('tj-tampil').value = 'menunggu_admin';
        $('modal-tinjau').classList.add('hidden'); $('modal-tinjau').classList.remove('flex');
        if (adaPerubahan) location.reload();
    }
    function bukaTj(preCek, tujuan) {
        $('modal-tinjau').classList.remove('hidden'); $('modal-tinjau').classList.add('flex');
        muatTj(preCek, tujuan);
    }
    function aturRentangBulan() {
        const b = $('tj-bulan').value;
        if (!b) return;
        const [y, m] = b.split('-').map(Number);
        const akhir = new Date(y, m, 0).getDate();
        $('tj-dari').value = b + '-01';
        $('tj-sampai').value = b + '-' + String(akhir).padStart(2, '0');
    }
    if ($('btn-tinjau-bulan')) {
        $('btn-tinjau-bulan').addEventListener('click', () => {
            // popup ini selalu dibuka di mode "Menunggu admin", tidak mewarisi mode draft dari pembukaan sebelumnya
            $('tj-tampil').value = 'menunggu_admin';
            $('tj-shop').value = '';
            $('tj-batch').value = '';
            $('tj-set-semua').value = '';
            aturRentangBulan();
            bukaTj(false);
        });
        $('tj-muat').addEventListener('click', () => muatTj(false));
        $('tj-tampil').addEventListener('change', () => muatTj(false));
        $('tj-bulan').addEventListener('change', () => { aturRentangBulan(); muatTj(false); });
        $('tj-set-semua').addEventListener('change', e => {
            if (!e.target.value) return;
            document.querySelectorAll('.tj-tujuan').forEach(x => { x.value = e.target.value; });
            e.target.value = '';
        });
        $('tj-shop').addEventListener('change', gambarTj);
        $('tj-batch').addEventListener('change', gambarTj);
        $('tj-simpan').addEventListener('click', simpanTj);
        $('tj-batalkan').addEventListener('click', async () => {
            const ids = Array.from(document.querySelectorAll('.tj-cb:checked')).map(e => e.value);
            if (!ids.length) return;
            if (!confirm('Kembalikan ' + ids.length + ' order ke Menunggu admin? Order itu keluar dari rekap.')) return;
            let n = 0;
            for (let i = 0; i < ids.length; i += 500) {
                const r = await kirim(URL_BATALKAN, { ids: ids.slice(i, i + 500) });
                if (!r.ok || !r.data.ok) { alert((r.data && r.data.message) || 'Gagal.'); break; }
                n += r.data.diproses;
            }
            if (n) adaPerubahan = true;
            $('tj-info').textContent = n ? n + ' order dikembalikan.' : 'Tidak ada yang dikembalikan.';
            if (n) alert('Berhasil! ' + n + ' order dikembalikan ke Menunggu admin.');
            muatTj(false);
        });
        $('tj-tutup').addEventListener('click', tutupTj);
        $('tj-semua').addEventListener('change', e => { document.querySelectorAll('.tj-cb').forEach(c => { c.checked = e.target.checked; aturSyncSel(c); }); jmlTj(); });
        $('tj-isi').addEventListener('change', e => {
            if (!e.target.classList.contains('tj-cb')) return;
            aturSyncSel(e.target);
            jmlTj();
        });
    }
})();
</script>
@endif
