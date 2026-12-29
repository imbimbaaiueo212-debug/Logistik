@php $P = \App\Modules\Master\Models\Product::class; $petaMoq = \App\Modules\Master\Models\ProductMoq::peta(); $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
<div id="banner-lengkap" class="hidden mb-3 p-3 bg-red-50 border border-red-300 text-red-700 rounded-xl text-sm"></div>
<style>
    .inl{width:5.5rem;text-align:right;border:1px dashed #cbd5e1;background:#fff;border-radius:.375rem;padding:.15rem .3rem;font-size:.875rem}
    .inl:focus{border-color:#3b82f6;outline:none}
    .inl.sempit{width:3.5rem;text-align:center}.inl.tengah{width:6rem;text-align:center}
    .ro{display:inline-block;min-width:4.5rem;text-align:right;padding:.15rem .3rem;border:1px solid transparent;border-radius:.375rem;font-size:.875rem}
    .ro.kosong{border-color:#dc2626;background:#fef2f2;color:#9ca3af}
    .inl.kosong{border:1px solid #dc2626;background:#fef2f2}
    .inl.simpan{border-color:#16a34a;background:#dcfce7}.inl.gagal{border-color:#dc2626;background:#fee2e2}
</style>
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-2">No</th><th class="p-2">Label</th><th class="p-2">Nama Produk</th><th class="p-2">Jenis</th>
                <th class="p-2 text-right">Berat Satuan</th><th class="p-2 text-right">Berat Paket</th><th class="p-2 text-center">Isi</th><th class="p-2 text-center">Satuan Jual</th>
                @if(! empty($tampilMoq))<th class="p-2">Ukuran</th><th class="p-2 text-right">Halaman</th><th class="p-2 text-right" title="Minimum Order Quantity dari supplier">MOQ</th>@endif
                <th class="p-2 text-right">Harga Beli</th><th class="p-2">Rumus</th><th class="p-2 text-right">Harga Jual</th>
                @if(empty($tampilMoq))<th class="p-2">Status</th>@endif<th class="p-2">Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($items as $i => $it)
            @php
                $p = $it->produk;
                $belum = $it->belumDisetujui();
                $adaModul = $P::adalahModul($it->jenis);
                if ($belum) {
                    $beli = (float) $it->harga_beli_awal;
                    $jual = $it->hargaTampil()['paket'];
                    $pg = $it->pengaliUsulan() ?? ($adaModul ? $P::PENGALI_MODUL : $P::PENGALI_LAINNYA);
                    $bulat = $it->pembulatanUsulan() ?? 1000;
                } else {
                    $beli = $p ? (float) $p->harga_beli : 0;
                    $jual = $p && (float) $p->harga_jual > 0 ? (float) $p->harga_jual : null;
                    $bt = $p?->hargaBatch;
                    $pg = $bt ? ($adaModul ? $bt->pengaliModul() : $bt->pengaliLain()) : ($adaModul ? $P::PENGALI_MODUL : $P::PENGALI_LAINNYA);
                    $bulat = $bt ? $bt->pembulatan() : 1000;
                }
                $beda = $belum && $it->harga_bukti !== null && abs($beli - (float) $it->harga_bukti) > 0.5;
            @endphp
            <tr class="border-b hover:bg-gray-50 js-baris" data-url="{{ route('items.inline', $it) }}">
                <td class="p-2">{{ ($nomorAwal ?? 1) + $i }}</td>
                <td class="p-2 font-medium">{{ $it->label }}</td>
                <td class="p-2">{{ $it->name }}<div class="text-xs text-gray-400">{{ $it->sku }}</div><div class="miss text-[11px] text-red-600 font-medium"></div></td>
                <td class="p-2 text-gray-600">{{ $it->jenis }}</td>
                @php $isiJ = $it->isi_jual ?: $it->isi; @endphp
                @php $bv = $it->berat_satuan; @endphp
                <td class="p-1 text-right"><span class="ro" data-kolom="berat_satuan" data-nama="Berat Satuan" data-kosong="{{ (float) $bv > 0 ? '0' : '1' }}">{{ $bv !== null && (float) $bv > 0 ? rtrim(rtrim(number_format($bv, 4, ',', '.'), '0'), ',') : '-' }}</span></td>
                @php $bv = $it->berat_paket; @endphp
                <td class="p-1 text-right"><span class="ro" data-kolom="berat_paket" data-nama="Berat Paket" data-kosong="{{ (float) $bv > 0 ? '0' : '1' }}">{{ $bv !== null && (float) $bv > 0 ? rtrim(rtrim(number_format($bv, 4, ',', '.'), '0'), ',') : '-' }}</span></td>
                <td class="p-1 text-center"><span class="ro" data-kolom="isi_jual" data-nama="Isi" data-kosong="{{ (float) $isiJ > 0 ? '0' : '1' }}">{{ (float) $isiJ > 0 ? $isiJ : '-' }}</span></td>
                <td class="p-1 text-center"><span class="ro" data-kolom="satuan_jual" data-nama="Satuan Jual" data-kosong="{{ trim((string) $it->satuan_jual) !== '' ? '0' : '1' }}">{{ trim((string) $it->satuan_jual) !== '' ? $it->satuan_jual : '-' }}</span></td>
                @if(! empty($tampilMoq))
                <td class="p-2 whitespace-nowrap">{{ $it->ukuran ?: '-' }}</td>
                <td class="p-2 text-right">{{ (int) $it->hal > 0 ? (int) $it->hal : '-' }}</td>
                @php
                    $moqSup = $it->moqSupplierId();
                    $moqSemua = $petaMoq[$it->product_id] ?? [];
                @endphp
                <td class="p-1 text-right whitespace-nowrap">
                    @if($it->product_id && $moqSup && \App\Modules\Master\Models\ProductMoq::tersedia())
                        <input class="inl" data-kolom="moq" inputmode="numeric" value="{{ $moqSemua[$moqSup] ?? '' }}" placeholder="-" title="MOQ dari supplier {{ $p?->suppliers?->firstWhere('id', $moqSup)?->nama_supplier ?? $it->supplier?->nama_supplier }}; kosongkan untuk menghapus">
                    @elseif($moqSemua)
                        <span class="text-xs text-gray-600" title="Lebih dari satu supplier; ubah lewat Import MOQ">
                            @foreach($moqSemua as $sid => $mq){{ $p?->suppliers?->firstWhere('id', $sid)?->kode_supplier ?? ('#' . $sid) }} {{ number_format($mq, 0, ',', '.') }}@if(! $loop->last), @endif @endforeach
                        </span>
                    @else
                        <span class="text-gray-300">-</span>
                    @endif
                </td>
                @endif
                <td class="p-2 text-right whitespace-nowrap">{{ $beli > 0 ? $rp($beli) : '-' }}
                    @if($beda)<div class="text-[11px] text-red-600" title="Harga di bukti {{ $rp($it->harga_bukti) }}">Beda dari bukti</div>@endif
                </td>
                <td class="p-2 text-xs text-gray-600 whitespace-nowrap">&times;{{ rtrim(rtrim(number_format($pg, 4, ',', '.'), '0'), ',') }} · bulat {{ number_format($bulat, 0, ',', '.') }}</td>
                <td class="p-2 text-right whitespace-nowrap">{{ $jual ? $rp($jual) : '-' }}</td>
                @if(empty($tampilMoq))
                <td class="p-2 whitespace-nowrap">
                    @if(($it->persetujuan ?? 'disetujui') === 'menunggu')
                        <span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded" title="Menunggu persetujuan admin">Menunggu</span>
                    @elseif(($it->persetujuan ?? 'disetujui') === 'ditolak')
                        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded" title="{{ $it->catatan_persetujuan }}">Ditolak</span>
                    @elseif($beli <= 0)
                        <a href="{{ route('penyesuaian-harga.index') }}" class="text-xs bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded" title="Isi lewat Quotation Beli">Belum ada harga</a>
                    @else
                        <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded">Disetujui</span>
                    @endif
                </td>
                @endif
                <td class="p-2 whitespace-nowrap">
                    <a href="{{ route('items.edit', $it) }}" class="text-blue-600 hover:underline">Edit</a>
                    <form action="{{ route('items.destroy', $it) }}" method="POST" class="inline" onsubmit="return confirm('Hapus item {{ $it->label }}? Produknya hilang dari Master Produk (Rekap); riwayat harga dan order tetap tersimpan.')">
                        @csrf @method('DELETE')
                        <button class="text-red-600 hover:underline ml-2">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ ! empty($tampilMoq) ? 15 : 13 }}" class="p-6 text-center text-gray-400">{{ ! empty($tampilMoq) ? 'Belum ada item yang punya MOQ. Upload MOQ dari supplier lewat Import MOQ di atas.' : 'Belum ada item.' }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="text-xs text-gray-500 mt-2">Semua kolom di tabel ini hanya tampil. Untuk mengubah data (berat, isi, satuan jual, harga beli, pengali, pembulatan, dll) klik tombol Edit.</p>
<script>
(function () {
    var tb = document.querySelector('tr.js-baris'); tb = tb && tb.closest('table');
    if (!tb || tb.dataset.siap) return; tb.dataset.siap = '1';
    var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
    function kosong(el) { if (el.tagName === 'SPAN') return el.dataset.kosong === '1'; var v = el.value.trim().replace(',', '.'); return v === '' || (el.dataset.kolom !== 'satuan_jual' && !(parseFloat(v) > 0)); }
    function cekBaris(tr) {
        var hilang = [];
        tr.querySelectorAll('[data-nama]').forEach(function (el) { var k = kosong(el); el.classList.toggle('kosong', k); if (k) hilang.push(el.dataset.nama); });
        var m = tr.querySelector('.miss'); if (m) m.textContent = hilang.length ? 'Belum diisi: ' + hilang.join(', ') : '';
        tr.dataset.hilang = hilang.length ? '1' : '0';
        return hilang.length;
    }
    function banner() {
        var n = 0, nama = [];
        tb.querySelectorAll('tr.js-baris').forEach(function (tr) {
            if (tr.dataset.hilang === '1') n++;
            tr.querySelectorAll('[data-nama].kosong').forEach(function (el) { if (nama.indexOf(el.dataset.nama) < 0) nama.push(el.dataset.nama); });
        });
        var b = document.getElementById('banner-lengkap');
        b.classList.toggle('hidden', n === 0);
        b.textContent = n ? n + ' Item belum lengkap: ' + nama.join(', ') + ' belum diisi. Isi langsung di kolom yang bertanda merah.' : '';
    }
    function semua() { tb.querySelectorAll('tr.js-baris').forEach(cekBaris); banner(); }
    tb.addEventListener('focusin', function (e) { if (e.target.classList.contains('inl')) e.target.dataset.awal = e.target.value; });
    tb.addEventListener('keydown', function (e) {
        if (!e.target.classList.contains('inl')) return;
        if (e.key === 'Enter') { e.preventDefault(); e.target.blur(); }
        if (e.key === 'Escape') { e.target.value = e.target.dataset.awal || ''; e.target.blur(); }
    });
    tb.addEventListener('focusout', function (e) {
        var el = e.target;
        if (!el.classList.contains('inl')) return;
        var tr = el.closest('tr');
        if (el.value === el.dataset.awal) { cekBaris(tr); banner(); return; }
        fetch(tr.dataset.url, { method: 'PATCH', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token}, body: JSON.stringify({kolom: el.dataset.kolom, nilai: el.value}) })
        .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
        .then(function (h) {
            if (!h.ok) { el.classList.add('gagal'); alert((h.j && (h.j.pesan || h.j.message)) || 'Gagal menyimpan'); el.value = el.dataset.awal; setTimeout(function () { el.classList.remove('gagal'); }, 1500); cekBaris(tr); banner(); return; }
            var d = h.j, set = function (k, v) { var x = tr.querySelector('[data-kolom="' + k + '"]'); if (x && x.tagName === 'SPAN') { x.textContent = v ? v : '-'; x.dataset.kosong = (parseFloat(String(v).replace(/\./g, '').replace(',', '.')) > 0) ? '0' : '1'; return; } if (x && x !== document.activeElement) x.value = v == null ? '' : String(v).replace(/\./g, '').replace(',', '.'); };
            set('berat_satuan', d.berat_satuan); set('berat_paket', d.berat_paket); set('isi_jual', d.isi_jual); set('satuan_jual', d.satuan_jual); set('harga_beli_awal', d.harga_beli_awal);
            el.classList.add('simpan'); setTimeout(function () { el.classList.remove('simpan'); }, 1200);
            cekBaris(tr); banner();
        }).catch(function () { alert('Gagal menyimpan, coba lagi.'); el.value = el.dataset.awal; cekBaris(tr); banner(); });
    });
    semua();
})();
</script>
