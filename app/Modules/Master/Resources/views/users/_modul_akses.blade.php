@php
    // Urutan dan pengelompokan mengikuti sidebar Home. [judul grup => [key modul => keterangan isi menu]]
    $grupModul = [
        'MENU UTAMA' => [
            'master_gudang' => 'Master Gudang',
            'pembelian'     => 'Purchase Request, Purchase Order, Stok Masuk, Penerimaan Barang, Rekap Saldo',
            'stok_gudang'   => 'Transfer Gudang, Distribusi, Return Distribusi, Stok Gudang, Kartu Stok, Stok Opname, Reject',
        ],
        'DATABASE MASTER' => [
            'user'    => 'User biMBA Shop, Unit Kemitraan',
            'produk'  => 'Item, Rekap Produk Master, Quotation',
            'suplier' => 'Supplier dan Produk Supplier',
            'stokis'  => 'Stokis Aktif / Pasif',
        ],
        'ADM OPS LOGISTIK' => [
            'pemesanan' => 'Import biMBA Shop, Majalah, Kalender, Modul/ATK/Seragam, Order Pasif, Tanda Terima, Sertifikat',
            'kasdana'   => 'Import Kasdana',
            'penjualan' => 'Jakarta, Logistik, Rekap Penjualan, Daftar Rekap, Rekap Unit Aktif',
            'persiapan' => 'Picking Jakarta dan Logistik (Aktif, Pasif), Ketersediaan Barang',
            'qc'        => 'QC Outgoing Jakarta, Logistik, Order Manual',
            'distribusi' => 'Packing, Ekspedisi, Service',
        ],
    ];
    $tipeInput = $tipe ?? 'checkbox';
    $dipakai = [];
@endphp
<div class="border rounded-lg p-3 space-y-4" id="modul-akses">
    @foreach($grupModul as $judul => $daftar)
        @php $ada = $modules->filter(fn ($m) => isset($daftar[$m->key])); @endphp
        @if($ada->isNotEmpty())
            <div>
                <div class="text-[11px] font-semibold tracking-wide text-gray-400 mb-1">{{ $judul }}</div>
                @foreach($ada as $m)
                    @php $dipakai[] = $m->id; @endphp
                    <label class="flex items-start gap-2 mb-1.5">
                        <input type="{{ $tipeInput }}" name="modules[]" value="{{ $m->id }}" data-key="{{ $m->key }}" class="mt-1"
                               {{ $user->modules->contains($m->id) ? 'checked' : '' }}>
                        <span>
                            <span class="font-medium">{{ $m->name }}</span>
                            <span class="block text-xs text-gray-500">{{ $daftar[$m->key] }}</span>
                        </span>
                    </label>
                    <div class="ml-6 mb-2" data-panel="{{ $m->key }}"></div>
                @endforeach
            </div>
        @endif
    @endforeach
    @php $sisa = $modules->reject(fn ($m) => in_array($m->id, $dipakai)); @endphp
    @if($sisa->isNotEmpty())
        <div>
            <div class="text-[11px] font-semibold tracking-wide text-gray-400 mb-1">LAINNYA</div>
            @foreach($sisa as $m)
                <label class="flex items-center gap-2 mb-1.5">
                    <input type="{{ $tipeInput }}" name="modules[]" value="{{ $m->id }}" data-key="{{ $m->key }}" {{ $user->modules->contains($m->id) ? 'checked' : '' }}>
                    {{ $m->name }}
                </label>
            @endforeach
        </div>
    @endif
    <p class="text-xs text-gray-400">Home selalu tampil. User Aplikasi dan Report Pengeluaran khusus admin.</p>
</div>

<script>
/* Pilihan submenu per modul. Daftar submenu dibaca langsung dari sidebar Home (window.HsMenu), jadi selalu sama dengan menu yang tampil. */
(function () {
    const batas = @json((object) $user->batasMenu());
    const wrap = document.getElementById('modul-akses');
    if (!wrap) return;

    function mulai() {
        if (!window.HsMenu) return;
        const form = wrap.closest('form');
        const modulInput = key => wrap.querySelector('input[data-key="' + key + '"]');
        const daunDari = (nodes, out) => { nodes.forEach(n => { if (n.path) out.push(n); else if (n.anak) daunDari(n.anak, out); }); return out; };

        // kelompokkan per modul (satu modul bisa punya lebih dari satu menu induk)
        const perModul = {};
        window.HsMenu.pohon().forEach(t => { (perModul[t.modul] = perModul[t.modul] || []).push(t); });

        Object.keys(perModul).forEach(function (key) {
            const input = modulInput(key), panel = wrap.querySelector('[data-panel="' + key + '"]');
            if (!input || !panel) return;
            const semuaDaun = [];
            perModul[key].forEach(t => daunDari(t.anak, semuaDaun));
            if (!semuaDaun.length) return;

            const terbatas = Object.prototype.hasOwnProperty.call(batas, key) ? new Set(batas[key]) : null;
            const awalCentang = input.checked;

            const tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.className = 'text-xs text-blue-600 hover:underline';
            const kotak = document.createElement('div');
            kotak.className = 'hidden mt-1 border-l-2 border-gray-200 pl-3 space-y-1';
            panel.appendChild(tombol); panel.appendChild(kotak);

            const daun = [];   // checkbox daun
            function buat(nodes, ke) {
                nodes.forEach(function (n) {
                    if (n.judul) {
                        const h = document.createElement('div');
                        h.className = 'text-[11px] font-semibold text-gray-400 mt-1';
                        h.textContent = n.judul; ke.appendChild(h);
                    } else if (n.path) {
                        const l = document.createElement('label');
                        l.className = 'flex items-center gap-2 text-sm';
                        const c = document.createElement('input');
                        c.type = 'checkbox'; c.name = 'menu[' + key + '][]'; c.value = n.path;
                        c.checked = awalCentang && (!terbatas || terbatas.has(n.path));
                        l.appendChild(c); l.appendChild(document.createTextNode(n.label));
                        ke.appendChild(l); daun.push(c);
                    } else if (n.anak) {
                        const g = document.createElement('div');
                        const l = document.createElement('label');
                        l.className = 'flex items-center gap-2 text-sm font-medium';
                        const c = document.createElement('input'); c.type = 'checkbox'; c.dataset.grup = '1';
                        l.appendChild(c); l.appendChild(document.createTextNode(n.label));
                        const isi = document.createElement('div');
                        isi.className = 'ml-5 space-y-1';
                        g.appendChild(l); g.appendChild(isi); ke.appendChild(g);
                        const mulaiIdx = daun.length;
                        buat(n.anak, isi);
                        const anak = daun.slice(mulaiIdx);
                        c._anak = anak;
                        c.addEventListener('change', function () { anak.forEach(x => { x.checked = c.checked; }); segarkan(true); });
                        grup.push(c);
                    }
                });
            }
            const grup = [];
            perModul[key].forEach(function (t) {
                if (perModul[key].length > 1) {
                    const h = document.createElement('div'); h.className = 'text-xs font-semibold text-gray-500'; h.textContent = t.label; kotak.appendChild(h);
                }
                buat(t.anak, kotak);
            });

            function segarkan(dariMenu) {
                const n = daun.filter(x => x.checked).length;
                grup.forEach(g => { const a = g._anak.filter(x => x.checked).length; g.checked = a === g._anak.length && a > 0; g.indeterminate = a > 0 && a < g._anak.length; });
                if (dariMenu) { input.checked = n > 0; }
                input.indeterminate = n > 0 && n < daun.length;
                tombol.textContent = (kotak.classList.contains('hidden') ? '▸ ' : '▾ ') + 'Pilih menu (' + (n === daun.length ? 'semua' : n + ' dari ' + daun.length) + ')';
                tombol.dataset.n = n;
            }
            daun.forEach(c => c.addEventListener('change', function () {
                segarkan(true);
                if (input.type === 'radio' && input.checked) { input.dispatchEvent(new Event('change', { bubbles: true })); }
            }));
            tombol.addEventListener('click', function () { kotak.classList.toggle('hidden'); segarkan(false); });
            input._daun = daun; input._segarkan = segarkan;
            segarkan(false);
        });

        // centang / lepas modul => semua submenunya ikut
        wrap.addEventListener('change', function (e) {
            const t = e.target;
            if (!t.matches || !t.matches('input[name="modules[]"]')) return;
            if (t._daun && t.checked && !t._daun.some(x => x.checked)) { t._daun.forEach(x => { x.checked = true; }); }
            wrap.querySelectorAll('input[name="modules[]"]').forEach(function (m) {
                if (m._daun && !m.checked) { m._daun.forEach(x => { x.checked = false; }); }
                if (m._segarkan) { m._segarkan(false); }
            });
        });

        // modul yang semua submenunya dicentang = tanpa batas
        form.addEventListener('submit', function () {
            form.querySelectorAll('input[data-penuh]').forEach(x => x.remove());
            wrap.querySelectorAll('input[name="modules[]"]').forEach(function (m) {
                if (m._daun && m.checked && m._daun.every(x => x.checked)) {
                    const h = document.createElement('input'); h.type = 'hidden'; h.name = 'menu_penuh[' + m.dataset.key + ']'; h.value = '1'; h.dataset.penuh = '1';
                    form.appendChild(h);
                }
            });
        });
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', mulai); } else { mulai(); }
})();
</script>
