@extends('layouts.panel')

@section('title', 'Persetujuan Item ' . \Carbon\Carbon::parse($tgl)->format('d/m/Y'))

@section('content')
@include('partials.page-header', [
    'title'     => 'Persetujuan Item Rilis ' . \Carbon\Carbon::parse($tgl)->translatedFormat('j F Y'),
    'subtitle'  => 'Cek Harga Beli tiap Item dengan bukti, pilih ✓ atau ✗ untuk setiap Item, lalu submit sekali.',
    'back'      => route('persetujuan-item.index'),
    'backLabel' => 'Kembali',
])

@include('partials.flash')
@if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-700 rounded-xl text-sm">{{ $errors->first() }}</div>@endif

@php $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.'); @endphp

{{-- BUKTI WADAH --}}
<div class="rounded-2xl border p-4 mb-4 flex flex-wrap items-center gap-3 {{ $bukti ? 'bg-green-50/40 border-green-300' : 'bg-red-50/40 border-red-300' }}">
    <span class="font-semibold">Bukti Harga Beli</span>
    @if($bukti)
        <a href="{{ route('items.wadah.bukti', $tgl) }}" target="_blank" class="text-sm text-blue-600 underline">Lihat bukti ({{ $bukti['nama'] }})</a>
        <span class="text-xs text-gray-500">berlaku untuk semua Item pada Tanggal Rilis ini</span>
    @else
        <span class="text-sm text-red-600 font-medium">Belum ada bukti. Upload lewat menu Item, klik wadah tanggal ini.</span>
        <a href="{{ route('items.rilis', $tgl) }}" class="text-sm text-blue-600 underline">Buka wadah di menu Item</a>
    @endif
</div>

<div id="banner-baru" class="hidden mb-4 p-3 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded-xl text-sm">
    Ada perubahan Item di wadah ini. <a href="{{ route('persetujuan-item.rilis', $tgl) }}" class="underline font-medium">Muat ulang halaman</a> (isian Harga Beli yang sedang Anda ketik belum disimpan).
</div>

@if($menunggu->isNotEmpty())
<form id="form-setujui" action="{{ route('persetujuan-item.keputusan', $tgl) }}" method="POST" onsubmit="return submitKeputusan(this)">
    @csrf
    <input type="hidden" name="konfirmasi_beda" id="konfirmasi_beda" value="0">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 border-l-4 border-l-green-600 px-4 py-3 mb-4">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-isi="acc" class="border border-green-600 text-green-700 px-3 py-2 rounded-xl text-sm">&#10003; semua</button>
            <button type="button" data-isi="tolak" class="border border-red-500 text-red-600 px-3 py-2 rounded-xl text-sm">&#10007; semua</button>
            <button type="button" data-isi="" class="border border-gray-300 text-gray-600 px-3 py-2 rounded-xl text-sm">Kosongkan</button>
            <span id="ringkas-beda" class="text-sm ml-2"></span>
        </div>
        <div id="banner-lengkap" class="hidden mt-3 p-2 bg-red-50 border border-red-300 text-red-700 rounded-xl text-sm"></div>
        <div class="text-xs text-gray-600 mt-3">Pilih <b class="text-green-700">&#10003;</b> (setujui) atau <b class="text-red-600">&#10007;</b> (tolak) di kolom Keputusan, lalu submit sekali. Klik lagi untuk membatalkan pilihan. Semua Item harus dipilih.</div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto mb-4">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs">
                <tr>
                    <th class="px-3 py-3 text-left">No</th>
                    <th class="px-3 py-3 text-left">Produk</th>
                    <th class="px-3 py-3 text-left">Label</th>
                    <th class="px-3 py-3 text-left">SKU</th>
                    <th class="px-3 py-3 text-left">Supplier</th>
                    <th class="px-3 py-3 text-right">Berat Satuan</th>
                    <th class="px-3 py-3 text-right">Berat Paket</th>
                    <th class="px-3 py-3 text-center">Isi</th>
                    <th class="px-3 py-3 text-center">Satuan Jual</th>
                    <th class="px-3 py-3 text-right">Harga Beli</th>
                    <th class="px-3 py-3 text-right">Harga Jual (rumus)</th>
                    <th class="px-3 py-3 text-left">Role</th>
                    <th class="px-3 py-3 text-left">Keputusan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            @foreach($menunggu as $it)
                @php $pv = $perolehan[$it->id]; $beli = old('harga_beli.' . $it->id, $it->harga_beli_awal !== null ? (float) $it->harga_beli_awal : ''); @endphp
                <tr class="align-top js-baris" data-url="{{ route('items.inline', $it) }}" data-id="{{ $it->id }}" data-pengali="{{ $pv['pengali'] }}" data-isi="{{ $pv['isi'] }}" data-bukti="{{ $it->harga_bukti !== null ? (float) $it->harga_bukti : '' }}">
                    <td class="px-3 py-3 text-gray-500">{{ $loop->iteration }}</td>
                    <td class="px-3 py-3">
                        <div class="font-medium">{{ $it->name }}</div>
                        <div class="text-xs text-gray-400">{{ $it->jenis }} / {{ $it->kategori }} / {{ $it->sub_kategori }}</div>
                        <div class="miss text-[11px] text-red-600 font-medium"></div>
                        <a href="{{ route('items.edit', $it) }}" class="text-[11px] text-blue-600 hover:underline">Edit Item</a>
                    </td>
                    <td class="px-3 py-3 font-mono text-xs">{{ $it->label ?: '-' }}</td>
                    <td class="px-3 py-3 font-mono text-xs">{{ $it->sku ?: '-' }}</td>
                    <td class="px-3 py-3">{{ $supplierNama[$it->supplier_id] ?? '-' }}</td>
                    @php $isiJ = $it->isi_jual ?: $it->isi; $fb = fn ($n) => $n !== null ? rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.') : ''; @endphp
                    <td class="px-2 py-3 text-right"><span class="inl ro" data-kolom="berat_satuan" data-nama="Berat Satuan" data-kosong="{{ (float) $it->berat_satuan > 0 ? '0' : '1' }}">{{ (float) $it->berat_satuan > 0 ? $fb($it->berat_satuan) : '-' }}</span></td>
                    <td class="px-2 py-3 text-right"><span class="inl ro" data-kolom="berat_paket" data-nama="Berat Paket" data-kosong="{{ (float) $it->berat_paket > 0 ? '0' : '1' }}">{{ (float) $it->berat_paket > 0 ? $fb($it->berat_paket) : '-' }}</span></td>
                    <td class="px-2 py-3 text-center"><span class="inl ro sempit" data-kolom="isi_jual" data-nama="Isi" data-kosong="{{ (float) $isiJ > 0 ? '0' : '1' }}">{{ (float) $isiJ > 0 ? $isiJ : '-' }}</span></td>
                    <td class="px-2 py-3 text-center"><span class="inl ro tengah" data-kolom="satuan_jual" data-nama="Satuan Jual" data-kosong="{{ trim((string) $it->satuan_jual) !== '' ? '0' : '1' }}">{{ trim((string) $it->satuan_jual) !== '' ? $it->satuan_jual : '-' }}</span></td>
                    <td class="px-3 py-3 text-right">
                        <input type="number" min="0" step="any" name="harga_beli[{{ $it->id }}]" value="{{ $beli }}" required readonly tabindex="-1" class="js-beli border rounded px-2 py-1 w-32 text-right bg-gray-50 text-gray-700 pointer-events-none" placeholder="Harga Beli">
                        <div class="js-notif text-[11px] mt-1"></div>
                    </td>
                    <td class="px-3 py-3 text-right font-medium js-jual">{{ $pv['jual'] > 0 ? $rp($pv['jual']) : '-' }}<div class="text-[11px] font-normal text-gray-400">×{{ rtrim(rtrim(number_format($pv['pengali'], 2, ',', ''), '0'), ',') }}, dibulatkan 1.000, ×isi {{ $pv['isi'] }}</div></td>
                    <td class="px-3 py-3">
                        <select name="role[{{ $it->id }}]" class="border rounded px-2 py-1">
                            <option value="">(kosong)</option>
                            @foreach(['jual' => 'Jual', 'stock' => 'Stock', 'tidak_dijual' => 'Tidak dijual'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('role.' . $it->id) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="px-3 py-3">
                        @php $lama = old('keputusan.' . $it->id); @endphp
                        <div class="kep">
                            <label title="Setujui"><input type="radio" name="keputusan[{{ $it->id }}]" value="acc" {{ $lama === 'acc' ? 'checked' : '' }}><span class="ya">&#10003;</span></label>
                            <label title="Tolak"><input type="radio" name="keputusan[{{ $it->id }}]" value="tolak" {{ $lama === 'tolak' ? 'checked' : '' }}><span class="tdk">&#10007;</span></label>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 px-4 py-3 mb-6 flex flex-wrap items-end gap-3">
        <div class="grow max-w-xl">
            <label class="block text-[11px] text-gray-500 mb-0.5">Alasan penolakan (wajib bila ada yang &#10007;)</label>
            <input type="text" name="catatan" value="{{ old('catatan') }}" maxlength="500" placeholder="Contoh: harga tidak sesuai bukti" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white">
        </div>
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold">Submit Keputusan (<span id="jmlAcc">0</span> &#10003; &middot; <span id="jmlTolak">0</span> &#10007; &middot; <span id="jmlKosong">0</span> belum)</button>
    </div>
</form>
@else
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-4 text-center text-gray-400">Tidak ada Item yang menunggu di wadah ini.</div>
@endif

@if($ditolak->isNotEmpty())
<div class="bg-white rounded-2xl shadow-sm border border-red-200 overflow-x-auto mb-4">
    <div class="px-4 py-3 font-semibold text-red-700 border-b">Ditolak ({{ $ditolak->count() }})</div>
    <table class="min-w-full text-sm">
        <tbody class="divide-y divide-gray-100">
        @foreach($ditolak as $it)
            <tr><td class="px-4 py-2">{{ $it->name }} <span class="text-xs text-gray-400">{{ $it->label }}</span></td><td class="px-4 py-2 text-red-600">{{ $it->catatan_persetujuan }}</td><td class="px-4 py-2 text-xs text-gray-400">{{ optional($it->diputuskan_pada)->format('d/m/Y H:i') }}; pembuat bisa memperbaiki lewat menu Item</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif

@if($disetujui->isNotEmpty())
<div class="bg-white rounded-2xl shadow-sm border border-green-200 overflow-x-auto mb-4">
    <div class="px-4 py-3 font-semibold text-green-700 border-b">Disetujui ({{ $disetujui->count() }})</div>
    <table class="min-w-full text-sm">
        <tbody class="divide-y divide-gray-100">
        @foreach($disetujui as $it)
            <tr><td class="px-4 py-2">{{ $it->name }} <span class="text-xs text-gray-400">{{ $it->label }}</span></td><td class="px-4 py-2 text-right">{{ $it->harga_beli_awal !== null ? $rp($it->harga_beli_awal) : '-' }}</td><td class="px-4 py-2 text-right">{{ $it->produk && (float) $it->produk->harga_jual > 0 ? $rp($it->produk->harga_jual) : '-' }}</td><td class="px-4 py-2 text-xs text-gray-400">{{ optional($it->diputuskan_pada)->format('d/m/Y H:i') }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif

<style>
    .inl{width:5.5rem;text-align:right;border:1px dashed #cbd5e1;background:#fff;border-radius:.375rem;padding:.15rem .3rem;font-size:.875rem}
    .inl.ro{display:inline-block;cursor:default;pointer-events:none;border-color:transparent;background:transparent}
    .inl.ro.kosong{border:1px solid #dc2626;background:#fef2f2}
    .inl:focus{border-color:#3b82f6;outline:none}
    .inl.sempit{width:3.5rem;text-align:center}.inl.tengah{width:6rem;text-align:center}
    .inl.kosong{border:1px solid #dc2626;background:#fef2f2}
    .inl.simpan{border-color:#16a34a;background:#dcfce7}.inl.gagal{border-color:#dc2626;background:#fee2e2}
    .kep { display: inline-flex; gap: 6px; }
    .kep label { position: relative; cursor: pointer; }
    .kep input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .kep span { display: inline-block; width: 32px; height: 32px; line-height: 30px; text-align: center; border: 1px solid #d1d5db; border-radius: 8px; color: #9ca3af; font-size: 17px; background: #fff; }
    .kep input:checked + span.ya { background: #16a34a; border-color: #16a34a; color: #fff; }
    .kep input:checked + span.tdk { background: #dc2626; border-color: #dc2626; color: #fff; }
    .kep.terkunci { opacity: .35; }
    .kep.terkunci label { cursor: not-allowed; }
    .kep input:focus-visible + span { outline: 2px solid #162749; outline-offset: 1px; }
</style>
<script>
const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

// Pratinjau Harga Jual + notif bila Harga Beli berbeda dari harga di bukti
function cekBaris(tr) {
    const inp = tr.querySelector('.js-beli'), n = tr.querySelector('.js-notif');
    const bukti = tr.dataset.bukti, beli = parseFloat(inp.value);
    tr.dataset.beda = '0';
    if (bukti === '') { n.className = 'js-notif text-[11px] mt-1 text-amber-600'; n.textContent = 'Harga di bukti belum diisi (isi di menu Item > klik wadah)'; }
    else if (!isFinite(beli) || Math.abs(beli - parseFloat(bukti)) > 0.5) { tr.dataset.beda = '1'; n.className = 'js-notif text-[11px] mt-1 text-red-600 font-medium'; n.textContent = 'BEDA dari bukti: di bukti ' + rupiah(parseFloat(bukti)); }
    else { n.className = 'js-notif text-[11px] mt-1 text-green-600'; n.textContent = 'Sesuai bukti'; }
}
function ringkas() {
    const el = document.getElementById('ringkas-beda'); if (!el) return;
    const beda = document.querySelectorAll('tr.js-baris[data-beda="1"]').length;
    el.innerHTML = beda ? '<span class="text-red-600 font-medium">' + beda + ' Item beda dari bukti</span>' : '<span class="text-green-600">Semua harga sesuai bukti</span>';
    if (document.querySelectorAll('tr.js-baris[data-bukti=""]').length) el.innerHTML += ' <span class="text-amber-600">&middot; ada harga bukti yang belum diisi</span>';
}
document.querySelectorAll('tr.js-baris').forEach(function (tr) {
    const inp = tr.querySelector('.js-beli'), out = tr.querySelector('.js-jual');
    const pengali = parseFloat(tr.dataset.pengali) || 1, isi = parseInt(tr.dataset.isi) || 1, step = 1000;
    function hitung() {
        const beli = parseFloat(inp.value) || 0;
        let satuan = Math.round(beli * pengali / step) * step;
        if (beli > 0 && satuan < step) satuan = step;
        const total = beli > 0 ? satuan * isi : 0;
        const info = out.querySelector('div');
        out.firstChild.nodeValue = total > 0 ? rupiah(total) : '-';
        if (info) out.appendChild(info);
        cekBaris(tr); ringkas();
    }
    inp.addEventListener('input', hitung);
    cekBaris(tr);
});
ringkas();

function pilihan(tr) { const c = tr.querySelector('.kep input:checked'); return c ? c.value : ''; }
function hitungKeputusan() {
    const n = { acc: 0, tolak: 0, '': 0 };
    document.querySelectorAll('tr.js-baris').forEach(function (tr) { n[pilihan(tr)]++; });
    document.getElementById('jmlAcc').textContent = n.acc;
    document.getElementById('jmlTolak').textContent = n.tolak;
    document.getElementById('jmlKosong').textContent = n[''];
    return n;
}
(function () {
    const radios = Array.from(document.querySelectorAll('.kep input'));
    function catat() { radios.forEach(function (i) { i.dataset.dipilih = i.checked ? '1' : ''; }); }
    radios.forEach(function (i) {
        i.addEventListener('click', function () { if (i.dataset.dipilih === '1') i.checked = false; catat(); hitungKeputusan(); });
    });
    document.querySelectorAll('button[data-isi]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('tr.js-baris').forEach(function (tr) {
                tr.querySelectorAll('.kep input').forEach(function (i) { if (!i.disabled) i.checked = i.value === b.dataset.isi; });
            });
            catat(); hitungKeputusan();
        });
    });
    catat(); hitungKeputusan();
})();
function submitKeputusan(form) {
    if (document.querySelectorAll('tr.js-baris[data-hilang="1"]').length) { alert('Masih ada data Item yang kosong (kolom merah). Lengkapi dulu sebelum menyetujui atau menolak.'); return false; }
    const n = hitungKeputusan();
    if (n[''] > 0) { alert('Masih ' + n[''] + ' Item belum dipilih \u2713 atau \u2717.'); return false; }
    if (n.tolak > 0 && form.querySelector('[name=catatan]').value.trim().length < 5) { alert('Ada Item yang ditolak: isi alasan penolakan (minimal 5 karakter).'); form.querySelector('[name=catatan]').focus(); return false; }
    let beda = 0;
    document.querySelectorAll('tr.js-baris').forEach(function (tr) { if (pilihan(tr) === 'acc' && tr.dataset.beda === '1') beda++; });
    let pesan = n.acc + ' Item disetujui (masuk Rekap Produk Master dengan Harga Beli di tabel), ' + n.tolak + ' ditolak. Lanjutkan?';
    if (beda) pesan = 'PERINGATAN: ' + beda + ' Item yang disetujui harganya BERBEDA dari bukti.\n\n' + pesan;
    if (!confirm(pesan)) return false;
    document.getElementById('konfirmasi_beda').value = beda ? '1' : '0';
    return true;
}

// Kolom berat/isi/satuan jual bisa diisi langsung di sini; Item yang belum lengkap tidak bisa diproses
(function () {
    const token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
    const kosong = el => { if (el.tagName === 'SPAN') return el.dataset.kosong === '1'; const v = el.value.trim().replace(',', '.'); return v === '' || (el.dataset.kolom !== 'satuan_jual' && !(parseFloat(v) > 0)); };
    function cekBaris(tr) {
        const hilang = [];
        tr.querySelectorAll('.inl').forEach(function (el) { const k = kosong(el); el.classList.toggle('kosong', k); if (k) hilang.push(el.dataset.nama); });
        const m = tr.querySelector('.miss'); if (m) m.textContent = hilang.length ? 'Belum diisi: ' + hilang.join(', ') : '';
        tr.dataset.hilang = hilang.length ? '1' : '0';
        // data belum lengkap: pilihan ✓ / ✗ dikunci (dan dilepas)
        tr.querySelectorAll('.kep input').forEach(function (i) { i.disabled = hilang.length > 0; if (hilang.length) { i.checked = false; i.dataset.dipilih = ''; } });
        tr.querySelectorAll('.kep').forEach(function (k) { k.title = hilang.length ? 'Lengkapi data Item dulu' : ''; k.classList.toggle('terkunci', hilang.length > 0); });
        if (typeof hitungKeputusan === 'function') hitungKeputusan();
    }
    function banner() {
        const n = document.querySelectorAll('tr.js-baris[data-hilang="1"]').length, b = document.getElementById('banner-lengkap');
        const nama = []; document.querySelectorAll('tr.js-baris .inl.kosong[data-nama]').forEach(function (el) { if (nama.indexOf(el.dataset.nama) < 0) nama.push(el.dataset.nama); });
        b.classList.toggle('hidden', n === 0);
        b.textContent = n ? n + ' Item belum lengkap: ' + nama.join(', ') + ' belum diisi, jadi belum bisa disetujui atau ditolak. Lengkapi lewat tombol Edit Item di tiap baris.' : '';
        document.querySelectorAll('#form-setujui button[type=submit]').forEach(function (x) { x.classList.toggle('opacity-50', n > 0); });
    }
    const baris = Array.from(document.querySelectorAll('tr.js-baris'));
    baris.forEach(function (tr) {
        tr.addEventListener('focusin', function (e) { if (e.target.classList.contains('inl')) e.target.dataset.awal = e.target.value; });
        tr.addEventListener('keydown', function (e) {
            if (!e.target.classList.contains('inl')) return;
            if (e.key === 'Enter') { e.preventDefault(); e.target.blur(); }
            if (e.key === 'Escape') { e.target.value = e.target.dataset.awal || ''; e.target.blur(); }
        });
        tr.addEventListener('focusout', function (e) {
            const el = e.target;
            if (!el.classList.contains('inl')) return;
            if (el.value === el.dataset.awal) { cekBaris(tr); banner(); return; }
            fetch(tr.dataset.url, { method: 'PATCH', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token}, body: JSON.stringify({kolom: el.dataset.kolom, nilai: el.value}) })
            .then(r => r.json().then(j => ({ok: r.ok, j: j})))
            .then(function (h) {
                if (!h.ok) { el.classList.add('gagal'); alert((h.j && (h.j.pesan || h.j.message)) || 'Gagal menyimpan'); el.value = el.dataset.awal; setTimeout(function () { el.classList.remove('gagal'); }, 1500); cekBaris(tr); banner(); return; }
                const d = h.j, set = function (k, v) { const x = tr.querySelector('[data-kolom="' + k + '"]'); if (x && x !== document.activeElement) x.value = v == null ? '' : String(v).replace(/\./g, '').replace(',', '.'); };
                set('berat_satuan', d.berat_satuan); set('berat_paket', d.berat_paket); set('isi_jual', d.isi_jual); set('satuan_jual', d.satuan_jual);
                if (d.isi_jual) { tr.dataset.isi = d.isi_jual; const b = tr.querySelector('.js-beli'); if (b) b.dispatchEvent(new Event('input')); }
                el.classList.add('simpan'); setTimeout(function () { el.classList.remove('simpan'); }, 1200);
                cekBaris(tr); banner();
            }).catch(function () { alert('Gagal menyimpan, coba lagi.'); el.value = el.dataset.awal; cekBaris(tr); banner(); });
        });
        cekBaris(tr);
    });
    banner();
})();

// Beri tahu bila ada Item baru/berubah di wadah ini (tanpa memuat ulang, supaya isian tidak hilang)
(function () {
    const awal = Array.from(document.querySelectorAll('tr.js-baris')).map(function (tr) { return parseInt(tr.dataset.id); }).sort().join(',');
    async function cek() {
        if (document.hidden) return;
        try {
            const r = await fetch(@json(route('persetujuan-item.data')) + '?tgl=' + @json($tgl), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!r.ok) return;
            const d = await r.json();
            if (d.ids.slice().sort().join(',') !== awal) document.getElementById('banner-baru').classList.remove('hidden');
        } catch (e) { /* abaikan */ }
    }
    setInterval(cek, 8000);
})();
</script>
@endsection
