@php
    $_P = \App\Modules\Master\Models\Product::class;
    $_fmt = fn ($x) => rtrim(rtrim(number_format($x, 4, ',', '.'), '0'), ',');
@endphp
<div class="rumus-jual rounded-xl border-2 border-emerald-300 bg-emerald-50/50 p-5"
     data-pengali-modul="{{ $_P::PENGALI_MODUL }}" data-pengali-lain="{{ $_P::PENGALI_LAINNYA }}">
    <div class="font-semibold text-emerald-900 mb-1">Harga Jual (rumus)</div>
    <div class="text-sm text-gray-600 mb-3">Angka di bawah adalah rumus yang dipakai sekarang. Ubah, lalu harga jual dihitung ulang otomatis.</div>
    @if(\App\Modules\Master\Models\Item::rumusAktif())
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
        <div>
            <label class="block text-sm font-medium mb-1">Pengali (&times;)</label>
            <input type="number" min="0.01" max="100" step="any" name="{{ $nmPengali }}" value="{{ $pengali ?? '' }}" placeholder="1,2" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 r-pengali-in">
            <small class="text-gray-600">Bawaan: <b>{{ $_fmt($_P::PENGALI_MODUL) }}</b> untuk jenis Modul, <b>{{ $_fmt($_P::PENGALI_LAINNYA) }}</b> untuk jenis lainnya. Sekarang dipakai: <b class="r-pengali">-</b></small>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Pembulatan per satuan (Rp)</label>
            <input type="number" min="0" step="1" name="{{ $nmBulat }}" value="{{ $bulat ?? '' }}" placeholder="1000" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 r-bulat-in">
            <small class="text-gray-600">Kelipatan pembulatan, bawaan Rp 1.000. Isi 0 kalau tidak mau dibulatkan.</small>
        </div>
    </div>
    @else
    <div class="text-sm text-amber-700 mb-3">Jalankan dulu SQL 11 (11-rumus-item.sql) supaya pengali dan pembulatan bisa diubah. Sementara memakai rumus bawaan.</div>
    <span class="hidden r-pengali"></span>
    @endif
    <div class="text-sm text-gray-700 mb-3">Rumus: Harga Beli &times; Pengali, dibulatkan per satuan, lalu &times; Isi Jual = Harga Jual paket.</div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs text-gray-600 mb-1">Harga biMBA Logistik (per satuan)</label>
            <input type="text" readonly class="w-full border border-gray-200 bg-gray-100 rounded-lg px-3 py-2 r-logistik" placeholder="-">
        </div>
        <div>
            <label class="block text-xs text-gray-600 mb-1">Rounded (per satuan)</label>
            <input type="text" readonly class="w-full border border-gray-200 bg-gray-100 rounded-lg px-3 py-2 r-rounded" placeholder="-">
        </div>
        <div>
            <label class="block text-xs text-gray-600 mb-1">Harga Jual biMBA Shop (paket)</label>
            <input type="text" readonly class="w-full border border-gray-200 bg-gray-100 rounded-lg px-3 py-2 r-paket" placeholder="-">
        </div>
    </div>
</div>
@once
<script>
(function () {
    const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    window.hitungRumusJual = function (box) {
        const sc = box.closest('.blok-item') || box.closest('form') || document;
        const cari = n => sc.querySelector('[name="' + n + '"],[name$="[' + n + ']"]');
        const beli = parseFloat((cari('harga_supplier') || {}).value) || 0;
        const isi = Math.max(1, parseInt((cari('isi_jual') || {}).value) || 1);
        const modul = ((cari('jenis') || {}).value || '').toLowerCase().indexOf('modul') >= 0;
        const pIn = box.querySelector('.r-pengali-in'), bIn = box.querySelector('.r-bulat-in');
        const pBawaan = parseFloat(modul ? box.dataset.pengaliModul : box.dataset.pengaliLain);
        const isiFile = (el, bawaan) => { if (!el) return; if (el.dataset.siap !== '1') { el.dataset.siap = '1'; el.dataset.manual = (el.value !== '' && Math.abs(parseFloat(el.value) - bawaan) > 0.00005) ? '1' : '0'; }
            if (el.dataset.manual !== '1' && document.activeElement !== el) el.value = bawaan; };
        isiFile(pIn, pBawaan); isiFile(bIn, 1000);
        const pg = (pIn && parseFloat(pIn.value) > 0) ? parseFloat(pIn.value) : pBawaan;
        const step = (bIn && bIn.value !== '') ? Math.max(0, parseInt(bIn.value) || 0) : 1000;
        const lab = box.querySelector('.r-pengali');
        if (lab) lab.textContent = '×' + String(pg).replace('.', ',') + (Math.abs(pg - pBawaan) > 0.00005 ? ' (diubah)' : (modul ? ' (bawaan Modul)' : ' (bawaan)'));
        const set = (c, v) => { box.querySelector(c).value = v; };
        if (beli <= 0) { set('.r-logistik', ''); set('.r-rounded', ''); set('.r-paket', ''); return; }
        const asli = beli * pg;
        let sat = step === 0 ? asli : Math.round(asli / step) * step;
        if (step > 0 && sat < step) sat = step;
        set('.r-logistik', rp(asli)); set('.r-rounded', rp(sat)); set('.r-paket', rp(sat * isi));
    };
    const semua = () => document.querySelectorAll('.rumus-jual').forEach(window.hitungRumusJual);
    document.addEventListener('input', e => { if (e.target.classList && (e.target.classList.contains('r-pengali-in') || e.target.classList.contains('r-bulat-in'))) e.target.dataset.manual = '1'; });
    document.addEventListener('focusout', e => { const t = e.target; if (t.classList && (t.classList.contains('r-pengali-in') || t.classList.contains('r-bulat-in')) && t.value === '') { t.dataset.manual = '0'; const b = t.closest('.rumus-jual'); if (b) window.hitungRumusJual(b); } });
    document.addEventListener('input', e => { const b = e.target.closest && (e.target.closest('.blok-item') || e.target.closest('form')); if (b) b.querySelectorAll('.rumus-jual').forEach(window.hitungRumusJual); });
    document.addEventListener('DOMContentLoaded', semua);
    if (document.readyState !== 'loading') semua();
})();
</script>
@endonce
