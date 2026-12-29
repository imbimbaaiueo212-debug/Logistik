{{-- Banner Sync Data di latar belakang. Tampil di semua menu selama ada sync berjalan / gagal / baru selesai. --}}
<div id="sync-banner" class="fixed bottom-4 right-4 z-[60] w-[22rem] max-w-[calc(100vw-2rem)] space-y-3 hidden"></div>

<script>
(function () {
    if (window.__syncBanner) return;
    window.__syncBanner = true;

    const U = {
        status:    "{{ route('penjualan.sync.status') }}",
        mulai:     j => "{{ url('penjualan/sync/mulai') }}/" + j,
        aksi:      (id, a) => "{{ url('penjualan/sync') }}/" + id + "/" + a,
    };
    const CSRF = "{{ csrf_token() }}";
    const box = document.getElementById('sync-banner');
    const n = v => (v || 0).toLocaleString('id-ID');
    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let timer = null, sibuk = false, terakhirData = null;

    function tutupId() { try { return parseInt(localStorage.getItem('sync_tutup_id') || '0', 10); } catch (e) { return 0; } }
    function simpanTutup(id) { try { localStorage.setItem('sync_tutup_id', String(id)); } catch (e) {} }

    async function panggil(url, method) {
        const r = await fetch(url, { method: method || 'GET', credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        if (!r.ok) { let p = null; try { p = await r.json(); } catch (e) {} throw new Error((p && p.pesan) || ('HTTP ' + r.status)); }
        return r.json();
    }

    function kartu(p, cron) {
        const warna = p.status === 'gagal' ? 'border-red-300 bg-red-50' : (p.status === 'selesai' ? 'border-green-300 bg-green-50' : (p.status === 'batal' ? 'border-gray-300 bg-gray-50' : 'border-purple-300 bg-white'));
        let judul = p.label, info = '', tombol = '';
        if (p.status === 'jalan') {
            info = '<div class="text-xs text-gray-600 mb-1">Langkah: <b>' + esc(p.langkah) + '</b> · batch ke-' + n(p.batch) + '</div>';
            tombol = '<button data-aksi="batal" data-id="' + p.id + '" class="px-2 py-1 rounded bg-white border border-gray-300 text-xs text-gray-700">Batalkan</button>';
        } else if (p.status === 'gagal') {
            judul += ' — berhenti';
            info = '<div class="text-xs text-red-700 mb-1">' + esc(p.pesan || 'Terjadi kesalahan.') + '<br>Data yang sudah masuk tetap tersimpan.</div>';
            tombol = '<button data-aksi="lanjutkan" data-id="' + p.id + '" class="px-2 py-1 rounded bg-purple-600 text-white text-xs">Lanjutkan</button> ' +
                     '<button data-aksi="batal" data-id="' + p.id + '" class="px-2 py-1 rounded bg-white border border-gray-300 text-xs text-gray-700">Batalkan</button>';
        } else if (p.status === 'selesai') {
            judul += ' — selesai ✅';
            info = '<div class="text-xs text-green-800 mb-1">Selesai ' + esc(p.selesai || '') + '.' + (p.puw ? '<br>Kalender PUW: ' + esc(p.puw) : '') + '</div>';
            tombol = '<button data-aksi="muat" class="px-2 py-1 rounded bg-green-600 text-white text-xs">Muat ulang halaman</button> ' +
                     '<button data-aksi="tutup" data-id="' + p.id + '" class="px-2 py-1 rounded bg-white border border-gray-300 text-xs text-gray-700">Tutup</button>';
        } else {
            judul += ' — dibatalkan';
            info = '<div class="text-xs text-gray-600 mb-1">' + esc(p.pesan || '') + '</div>';
            tombol = '<button data-aksi="tutup" data-id="' + p.id + '" class="px-2 py-1 rounded bg-white border border-gray-300 text-xs text-gray-700">Tutup</button>';
        }
        const peringatan = (p.status === 'jalan' && !cron)
            ? '<div class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded px-2 py-1 mb-2">Cron server belum terdeteksi — sync hanya maju selama halaman ini terbuka.</div>' : '';
        return '<div class="rounded-xl border shadow-lg p-3 text-sm ' + warna + '">' +
            '<div class="font-semibold text-gray-800 mb-1">' + esc(judul) + '</div>' + info + peringatan +
            '<div class="w-full h-2 bg-gray-200 rounded overflow-hidden mb-1"><div class="h-2 ' + (p.status === 'gagal' ? 'bg-red-500' : (p.status === 'selesai' ? 'bg-green-500' : 'bg-purple-600')) + '" style="width:' + p.persen + '%"></div></div>' +
            '<div class="text-xs text-gray-700 mb-2">Order dicek <b>' + n(p.dicek) + '</b> · masuk <b>' + n(p.masuk) + '</b>' + (p.error ? ' · <span class="text-red-600">error ' + n(p.error) + '</span>' : '') +
            (p.oleh ? '<br><span class="text-gray-500">Dimulai ' + esc(p.oleh) + ', ' + esc(p.mulai || '') + '</span>' : '') + '</div>' +
            '<div class="flex gap-2">' + tombol + '</div></div>';
    }

    function gambar(d) {
        terakhirData = d;
        const sudahTutup = tutupId();
        const daftar = d.proses.slice();
        d.terakhir.forEach(p => { if (p.id > sudahTutup && !daftar.some(x => x.jenis === p.jenis)) daftar.push(p); });
        if (!daftar.length) { box.classList.add('hidden'); box.innerHTML = ''; return; }
        box.innerHTML = daftar.map(p => kartu(p, d.cron)).join('');
        box.classList.remove('hidden');
    }

    box.addEventListener('click', async function (e) {
        const b = e.target.closest('button[data-aksi]');
        if (!b) return;
        const a = b.dataset.aksi, id = b.dataset.id;
        if (a === 'muat') { location.reload(); return; }
        if (a === 'tutup') { simpanTutup(parseInt(id, 10)); gambar(terakhirData); return; }
        if (a === 'batal' && !confirm('Batalkan sync ini? Data yang sudah masuk tetap tersimpan.')) return;
        b.disabled = true;
        try { gambar(await panggil(U.aksi(id, a), 'POST')); } catch (err) { alert(err.message); }
        jadwalkan(1000);
    });

    async function putaran() {
        timer = null;
        if (sibuk) { jadwalkan(2000); return; }
        sibuk = true;
        try {
            let d = await panggil(U.status);
            // Tanpa cron: halaman ini yang mendorong satu batch (server menolak bila cron ternyata hidup / sedang dikerjakan pihak lain)
            const jalan = d.proses.find(p => p.status === 'jalan');
            if (jalan && !d.cron) { d = await panggil(U.aksi(jalan.id, 'tick'), 'POST'); }
            gambar(d);
            jadwalkan(d.proses.length ? (d.cron ? 4000 : 500) : 60000);
        } catch (err) {
            jadwalkan(15000);     // koneksi putus sebentar / tidak punya akses modul: coba lagi nanti, diam saja
        } finally { sibuk = false; }
    }
    function jadwalkan(ms) { if (timer) clearTimeout(timer); timer = setTimeout(putaran, ms); }

    // Dipanggil tombol Sync Data di halaman Jakarta / Logistik
    window.syncMulai = async function (jenis) {
        try { gambar(await panggil(U.mulai(jenis), 'POST')); jadwalkan(500); }
        catch (err) { alert('Sync tidak bisa dimulai: ' + err.message); }
    };

    jadwalkan(300);
})();
</script>
