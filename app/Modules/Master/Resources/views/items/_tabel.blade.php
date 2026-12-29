@php
    $P = \App\Modules\Master\Models\Product::class;
    $pol = 'sticky top-0 z-30 p-2 border-b border-gray-300 bg-gray-100 align-middle';
    $g = 'sticky top-0 z-30 h-9 p-1 text-center text-xs font-bold border-l-2 border-gray-500';
    $hh = 'sticky z-30 p-2 text-xs font-semibold border-b border-gray-300';
    $fmtBerat = fn ($n, $d = 3) => $n !== null && $n !== '' ? rtrim(rtrim(number_format((float) $n, $d, ',', '.'), '0'), ',') : '';
    $ket2 = fn (array $i) => new \Illuminate\Support\HtmlString(
        '<span class="block whitespace-nowrap text-[10px] font-normal leading-tight text-gray-500">Harga ' . e($i['tahun']) . '</span>'
        . ($i['tahun'] === '2024' ? '' : '<span class="block whitespace-nowrap text-[10px] font-normal leading-tight text-gray-500">Rilis ' . e($i['rilis']) . '</span>')
    );
@endphp
<style>
    .inl{width:5.5rem;text-align:right;border:1px dashed #cbd5e1;background:#fff;border-radius:.375rem;padding:.15rem .3rem;font-size:.875rem}
    .inl:hover{border-color:#d1d5db;background:#fff}
    .inl:focus{border-color:#3b82f6;background:#fff;outline:none}
    .inl.sempit{width:3.5rem;text-align:center}.inl.tengah{width:6rem;text-align:center}
    .inl.simpan{border-color:#16a34a;background:#dcfce7}.inl.gagal{border-color:#dc2626;background:#fee2e2}
</style>
<div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-280px)]" id="tabel-item">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th rowspan="2" class="{{ $pol }}">No</th><th rowspan="2" class="{{ $pol }}">Jenis</th><th rowspan="2" class="{{ $pol }}">Kategori</th><th rowspan="2" class="{{ $pol }}">Sub Kategori</th>
                <th rowspan="2" class="{{ $pol }}">Label</th><th rowspan="2" class="{{ $pol }}">SKU</th><th rowspan="2" class="{{ $pol }}">Nama Produk</th>
                <th colspan="4" class="{{ $g }} bg-sky-300 text-sky-950">NILAI HARGA BELI(Supplier)</th>
                <th colspan="2" class="{{ $g }} bg-emerald-300 text-emerald-950">NILAI HARGA JUAL(biMBA Logistik)<span class="block text-[10px] font-normal leading-tight">Rumus: Harga Beli &times; {{ rtrim(rtrim(number_format($P::PENGALI_MODUL, 4, ',', '.'), '0'), ',') }} (Modul) / &times; {{ rtrim(rtrim(number_format($P::PENGALI_LAINNYA, 4, ',', '.'), '0'), ',') }} (lainnya); Rounded = bulat Rp 1.000</span></th>
                <th colspan="4" class="{{ $g }} bg-amber-300 text-amber-950">NILAI HARGA JUAL(biMBA Shop)<span class="block text-[10px] font-normal leading-tight">Rumus: Harga Jual = Rounded &times; Isi; Berat = Berat Satuan &times; Isi</span></th>
                <th rowspan="2" class="{{ $pol }} text-center border-l-2 border-gray-500">Role</th>
                <th rowspan="2" class="{{ $pol }}">Keterangan (rumus)</th>
                <th rowspan="2" class="{{ $pol }}">Supplier</th>
                <th rowspan="2" class="{{ $pol }}">Tgl Rilis</th><th rowspan="2" class="{{ $pol }}">Status</th><th rowspan="2" class="{{ $pol }}">Aksi</th>
            </tr>
            <tr>
                <th class="{{ $hh }} bg-sky-100 text-right border-l-2 border-gray-500" style="top:36px">Berat <span class="text-[10px] font-normal">(edit)</span></th>
                <th class="{{ $hh }} bg-sky-100 text-right" style="top:36px">Harga <span class="text-[10px] font-normal">(edit)</span></th>
                <th class="{{ $hh }} bg-sky-100 text-center" style="top:36px">Isi <span class="text-[10px] font-normal">(edit)</span></th>
                <th class="{{ $hh }} bg-sky-100 text-center" style="top:36px">Satuan</th>
                <th class="{{ $hh }} bg-emerald-100 text-right border-l-2 border-gray-500" style="top:36px">Harga <span class="text-[10px] font-normal">(edit)</span></th>
                <th class="{{ $hh }} bg-emerald-100 text-right" style="top:36px">Rounded <span class="text-[10px] font-normal">(edit)</span></th>
                <th class="{{ $hh }} bg-amber-100 text-right border-l-2 border-gray-500" style="top:36px">Berat <span class="text-[10px] font-normal">(edit)</span></th>
                <th class="{{ $hh }} bg-amber-100 text-right" style="top:36px">Harga Jual <span class="text-[10px] font-normal">(edit)</span></th>
                <th class="{{ $hh }} bg-amber-100 text-center" style="top:36px">Isi <span class="text-[10px] font-normal">(edit)</span></th>
                <th class="{{ $hh }} bg-amber-100 text-center" style="top:36px">Satuan Jual <span class="text-[10px] font-normal">(edit)</span></th>
            </tr>
        </thead>
        <tbody>
        @forelse($items as $i => $it)
            @php
                $p = $it->produk;
                $isiJual = $it->isi_jual ?: $it->isi;
                $isiHitung = max(1, (int) ($isiJual ?: 1));
                $adaModul = $P::adalahModul($it->jenis);
                $bt = $p?->hargaBatch;
                $pengali = $bt ? ($adaModul ? $bt->pengaliModul() : $bt->pengaliLain()) : ($adaModul ? $P::PENGALI_MODUL : $P::PENGALI_LAINNYA);
                $dasar = $p ? $p->dasarHargaLogistik() : ['beli' => 0, 'batch' => null, 'info' => null];
                $pengaliDasar = $dasar['batch'] ? ($adaModul ? $dasar['batch']->pengaliModul() : $dasar['batch']->pengaliLain()) : ($adaModul ? $P::PENGALI_MODUL : $P::PENGALI_LAINNYA);
                $normal = ($dasar['beli'] ?? 0) > 0 ? (float) $dasar['beli'] * $pengaliDasar : null;
                $bulatSat = $p && $p->harga_jual ? (float) $p->harga_jual / $isiHitung : null;
                $ketRumus = $bt
                    ? '&times;' . rtrim(rtrim(number_format($pengali, 4, ',', '.'), '0'), ',') . ' · bulat Rp ' . number_format($bt->pembulatan(), 0, ',', '.') . ($bt->no_ra ? ' · ' . e($bt->no_ra) : '')
                    : 'Rumus 2024 &times;' . rtrim(rtrim(number_format($pengali, 4, ',', '.'), '0'), ',');
                if ($it->belumDisetujui() && \App\Modules\Master\Models\Item::rumusAktif() && ($it->pengaliUsulan() || $it->pembulatanUsulan() !== null)) {
                    $pgI = $it->pengaliUsulan() ?? $pengali;
                    $ketRumus = '&times;' . rtrim(rtrim(number_format($pgI, 4, ',', '.'), '0'), ',') . ' · bulat Rp ' . number_format($it->pembulatanUsulan() ?? 1000, 0, ',', '.') . ' · diubah di Item';
                }
                $ada = $p && (float) $p->harga_beli > 0;
                $infoBeli = $p ? $p->infoHargaBeli() : null;
                $infoJual = $p ? $p->infoHargaJual() : null;
                $belum = $it->belumDisetujui() && \App\Modules\Master\Models\Item::usulanAktif();
                $ht = $it->hargaTampil();
                $nf = fn ($x) => $x === null ? '' : (floor($x) == $x ? (int) $x : round($x, 2));
            @endphp
            <tr class="border-b hover:bg-gray-50" data-url="{{ route('items.inline', $it) }}">
                <td class="p-2">{{ ($nomorAwal ?? 1) + $i }}</td>
                <td class="p-2">{{ $it->jenis }}</td>
                <td class="p-2">{{ $it->kategori }}</td>
                <td class="p-2">{{ $it->sub_kategori }}</td>
                <td class="p-2 font-medium">{{ $it->label }}</td>
                <td class="p-2">{{ $it->sku }}</td>
                <td class="p-2">{{ $it->name }}</td>
                {{-- SUPPLIER --}}
                <td class="p-1 text-right bg-sky-50 border-l-2 border-gray-400"><input class="inl" data-kolom="berat_satuan" inputmode="decimal" value="{{ $fmtBerat($it->berat_satuan, 4) }}" placeholder="-"></td>
                <td class="p-2 text-right bg-sky-50">
                    @if(($it->persetujuan ?? 'disetujui') !== 'disetujui')
                        <input class="inl" style="width:6.5rem" data-kolom="harga_beli_awal" inputmode="numeric" value="{{ $it->harga_beli_awal !== null ? (int) round($it->harga_beli_awal) : '' }}" placeholder="-" title="Harga usulan; berlaku setelah disetujui admin">
                    @elseif($ada) Rp {{ number_format($p->harga_beli) }} {{ $ket2($infoBeli) }} @else - @endif
                </td>
                <td class="p-1 text-center bg-sky-50"><input class="inl sempit" data-kolom="isi" inputmode="numeric" value="{{ $it->isi }}"></td>
                <td class="p-2 text-center bg-sky-50">{{ $it->satuan }}</td>
                {{-- LOGISTIK --}}
                @if($belum)
                <td class="p-1 text-right bg-emerald-50 border-l-2 border-gray-400"><input class="inl" style="width:6.5rem" data-kolom="logistik_satuan" inputmode="decimal" value="{{ $nf($ht['logistik']) }}" placeholder="-" title="{{ $ht['manual'] ? 'Usulan manual' : 'Hasil rumus dari Harga Beli' }}; berlaku setelah disetujui admin"></td>
                <td class="p-1 text-right bg-emerald-50"><input class="inl" style="width:6.5rem" data-kolom="jual_satuan" inputmode="decimal" value="{{ $nf($ht['rounded']) }}" placeholder="-"></td>
                @else
                <td class="p-2 text-right bg-emerald-50 border-l-2 border-gray-400">{{ $normal !== null ? number_format($normal, 2, ',', '.') : '-' }}@if($normal !== null && $dasar['info']) {{ $ket2($dasar['info']) }} @endif</td>
                <td class="p-2 text-right bg-emerald-50">{{ $bulatSat !== null ? number_format($bulatSat, 0, ',', '.') : '-' }}@if($bulatSat !== null) {{ $ket2($infoJual) }} @endif</td>
                @endif
                {{-- SHOP --}}
                <td class="p-1 text-right bg-amber-50 border-l-2 border-gray-400"><input class="inl" data-kolom="berat_paket" inputmode="decimal" value="{{ $fmtBerat($it->berat_paket) }}" placeholder="-"></td>
                @if($belum)
                <td class="p-1 text-right bg-amber-50"><input class="inl" style="width:6.5rem" data-kolom="jual_paket" inputmode="decimal" value="{{ $nf($ht['paket']) }}" placeholder="-"></td>
                @else
                <td class="p-2 text-right bg-amber-50">
                    @if($p && $p->harga_jual) Rp {{ number_format($p->harga_jual) }} {{ $ket2($infoJual) }} @else - @endif
                    @php
                        $hp = $p?->barisHargaTerakhir();
                        $jualLama = $hp ? (float) $hp->harga_jual_sebelum : 0;
                        $jualBaru = (float) ($p->harga_jual ?? 0);
                    @endphp
                    @if($hp && $jualLama > 0 && $jualBaru > 0)
                        @php $persen = ($jualBaru - $jualLama) / $jualLama * 100; @endphp
                        <span title="Harga jual sebelumnya Rp {{ number_format($jualLama) }}" class="block whitespace-nowrap text-[10px] leading-tight {{ $persen >= 0 ? 'text-red-600' : 'text-green-700' }}">{{ $persen >= 0 ? '▲' : '▼' }} {{ number_format(abs($persen), 1, ',', '.') }}%</span>
                    @endif
                </td>
                @endif
                <td class="p-1 text-center bg-amber-50"><input class="inl sempit" data-kolom="isi_jual" inputmode="numeric" value="{{ $isiJual }}"></td>
                <td class="p-1 text-center bg-amber-50"><input class="inl tengah" data-kolom="satuan_jual" value="{{ $it->satuan_jual ?: ($isiHitung > 1 ? 'Paket' : 'Satuan') }}"></td>
                <td class="p-2 text-center border-l-2 border-gray-400">
                    <span class="px-3 py-1 rounded-full text-xs font-medium {{ $it->role == 'jual' ? 'bg-green-100 text-green-700' : ($it->role == 'tidak_dijual' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700') }}">{{ ucfirst(str_replace('_', ' ', $it->role ?? '')) }}</span>
                </td>
                <td class="p-2 text-xs whitespace-nowrap {{ $bt ? 'text-green-700' : 'text-amber-700' }}">{!! $ketRumus !!}</td>
                <td class="p-2 text-xs whitespace-nowrap">{{ $bt?->supplier?->nama_supplier ?: ($p?->barisBatchTerakhir?->batch?->supplier?->nama_supplier ?: ($it->supplier?->nama_supplier ?? ($p?->namaSupplierRelasi() ?: '-'))) }}</td>
                <td class="p-2">{{ $it->tanggal_rilis ? \Carbon\Carbon::parse($it->tanggal_rilis)->format('d/m/Y') : '-' }}</td>
                <td class="p-2 whitespace-nowrap">
                    @if(($it->persetujuan ?? 'disetujui') === 'menunggu')
                        <span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded" title="Menunggu persetujuan admin">Menunggu persetujuan</span>
                    @elseif(($it->persetujuan ?? 'disetujui') === 'ditolak')
                        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded" title="{{ $it->catatan_persetujuan }}">Ditolak: {{ \Illuminate\Support\Str::limit($it->catatan_persetujuan, 40) }}</span>
                    @elseif(! $ada)
                        <a href="{{ route('penyesuaian-harga.index') }}" class="text-xs bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded" title="Isi lewat Quotation Beli">Belum ada harga</a>
                    @else
                        <span class="text-xs text-green-700">Ada</span>
                    @endif
                </td>
                <td class="p-2 whitespace-nowrap">
                    <a href="{{ route('items.edit', $it) }}" class="text-blue-600 hover:underline">Edit</a>
                    <form action="{{ route('items.destroy', $it) }}" method="POST" class="inline" onsubmit="return confirm('Hapus item {{ $it->label }}? Produknya hilang dari Master Produk (Rekap); riwayat harga dan order tetap tersimpan.')">
                        @csrf @method('DELETE')
                        <button class="text-red-600 hover:underline ml-2">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="22" class="p-6 text-center text-gray-400">Belum ada item.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="text-xs text-gray-500 mt-2">Kolom bertanda (edit) bisa diubah langsung: klik angkanya, ubah, lalu Enter atau klik di luar. Harga Logistik/Shop untuk Item yang belum disetujui adalah usulan, baru berlaku setelah admin menyetujui (kosongkan kotaknya untuk kembali ke rumus). Item yang sudah disetujui diubah lewat Quotation Beli / Jual.</p>
<script>
(function () {
    var tb = document.getElementById('tabel-item');
    if (!tb || tb.dataset.siap) return;
    tb.dataset.siap = '1';
    var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
    tb.addEventListener('focusin', function (e) { if (e.target.classList.contains('inl')) e.target.dataset.awal = e.target.value; });
    tb.addEventListener('keydown', function (e) {
        if (e.target.classList.contains('inl') && e.key === 'Enter') { e.preventDefault(); e.target.blur(); }
        if (e.target.classList.contains('inl') && e.key === 'Escape') { e.target.value = e.target.dataset.awal || ''; e.target.blur(); }
    });
    tb.addEventListener('focusout', function (e) {
        var el = e.target;
        if (!el.classList.contains('inl') || el.value === el.dataset.awal) return;
        var tr = el.closest('tr');
        fetch(tr.dataset.url, {
            method: 'PATCH',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token},
            body: JSON.stringify({kolom: el.dataset.kolom, nilai: el.value})
        }).then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
        .then(function (h) {
            if (!h.ok) { el.classList.add('gagal'); el.title = (h.j && (h.j.pesan || h.j.message)) || 'Gagal menyimpan'; alert(el.title); el.value = el.dataset.awal; setTimeout(function () { el.classList.remove('gagal'); }, 1500); return; }
            var d = h.j, set = function (k, v) { var x = tr.querySelector('[data-kolom="' + k + '"]'); if (x && x !== document.activeElement) x.value = v == null ? '' : v; };
            set('berat_satuan', d.berat_satuan); if (d.harga) { set('logistik_satuan', d.harga.logistik_satuan); set('jual_satuan', d.harga.jual_satuan); set('jual_paket', d.harga.jual_paket); } set('harga_beli_awal', d.harga_beli_awal); set('isi', d.isi); set('isi_jual', d.isi_jual); set('satuan_jual', d.satuan_jual);
            set('berat_paket', d.berat_paket);
            el.classList.add('simpan'); setTimeout(function () { el.classList.remove('simpan'); }, 1200);
        }).catch(function () { el.classList.add('gagal'); alert('Gagal menyimpan, coba lagi.'); el.value = el.dataset.awal; });
    });
})();
</script>
