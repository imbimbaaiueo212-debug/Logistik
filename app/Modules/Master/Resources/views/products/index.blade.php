@extends('layouts.panel')

@section('title', 'Rekap Produk Master')

@section('content')
<style>
    /* pembatas antar kolom dan antar baris di Rekap Produk Master supaya tulisan tidak menyatu */
    #tabelRekap th, #tabelRekap td { border: 1px solid #d1d5db; padding: 6px 10px; vertical-align: middle; }
    #tabelRekap tbody tr:nth-child(even) td:not([class*="bg-"]) { background: #f9fafb; }
    #tabelRekap thead th { border-color: #9ca3af; }
    #tabelRekap td.border-l-2, #tabelRekap th.border-l-2 { border-left: 2px solid #6b7280; }
</style>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<div class="bg-white rounded-2xl shadow p-6">
    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ session('error') }}</div>
    @endif

    <div class="flex justify-between mb-6 items-center">
        <div><h3 class="text-xl font-semibold">Rekap Produk Master</h3><p class="text-sm text-gray-500">Hanya untuk dilihat. Data produk diubah di menu Item, harga lewat Quotation.</p></div>
        <div class="flex gap-2">
            @if(auth()->user() && auth()->user()->isAdmin())
            <a href="{{ route('products.duplikat') }}" class="bg-amber-500 text-white px-4 py-2 rounded hover:bg-amber-600">Cek Duplikat</a>
            @endif
            <a href="{{ route('products.export') }}" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">Export</a>
        </div>
    </div>

    <form method="GET" id="filterForm" class="flex flex-wrap gap-3 mb-5 items-end">

        <div>
            <label class="block text-sm font-medium mb-1">Jenis</label>
            <select name="jenis" id="filterJenis" class="border rounded px-3 py-2">
                <option value="">Semua Jenis</option>
                @foreach($jenisList as $jenis)
                    <option value="{{ $jenis }}" {{ request('jenis') == $jenis ? 'selected' : '' }}>
                        {{ $jenis }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Kategori</label>
            <select name="kategori" id="filterKategori" class="border rounded px-3 py-2">
                <option value="">Semua Kategori</option>
                @foreach($kategoriList as $kategori)
                    <option value="{{ $kategori }}" {{ request('kategori') == $kategori ? 'selected' : '' }}>
                        {{ $kategori }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Sub Kategori</label>
            <select name="sub_kategori" id="filterSubKategori" class="border rounded px-3 py-2">
                <option value="">Semua Sub Kategori</option>
                @foreach($subKategoriList as $sub)
                    <option value="{{ $sub }}" {{ request('sub_kategori') == $sub ? 'selected' : '' }}>
                        {{ $sub }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">SKU</label>
            <select name="label" id="filterLabel" class="border rounded px-3 py-2">
                <option value="">Semua Label</option>
                @foreach($labelList as $lbl)
                    <option value="{{ $lbl }}" {{ request('label') == $lbl ? 'selected' : '' }}>
                        {{ $lbl }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Tampilkan</label>
            <select name="per_page" id="filterPerPage" class="border rounded px-3 py-2">
                @foreach([10,20,50,100,250,500,1000,5000] as $n)
                    <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>
                        {{ $n }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
            Filter
        </button>

        <a href="{{ route('products.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
            Reset
        </a>

        {{-- Pilih kolom yang ditampilkan (tersimpan di browser) --}}
        <div class="relative">
            <button type="button" id="btnKolom" class="bg-white border border-gray-400 text-gray-700 px-4 py-2 rounded hover:bg-gray-50">
                Kolom ▾ <span id="jmlKolom" class="text-xs text-gray-500"></span>
            </button>
            <div id="panelKolom" class="hidden absolute z-50 mt-1 w-64 bg-white border border-gray-300 rounded-lg shadow-lg p-3 right-0">
                <div class="flex justify-between text-xs mb-2">
                    <button type="button" id="kolomSemua" class="text-blue-600 hover:underline">Tampilkan semua</button>
                    <button type="button" id="kolomTutup" class="text-gray-500 hover:underline">Tutup</button>
                </div>
                <div id="daftarKolom" class="space-y-1 text-sm max-h-72 overflow-y-auto"></div>
            </div>
        </div>

    </form>

    <div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-280px)]">
        <table id="tabelRekap" class="w-full border border-gray-200 text-sm">
            <thead>
                @php
                    $g  = 'sticky top-0 z-30 h-9 p-1 text-center text-xs font-bold border-l-2 border-gray-500';
                    $hh = 'sticky z-30 p-3';
                    $pol = 'sticky top-0 z-30 bg-gray-100 p-3';
                @endphp
                <tr>
                                        <th rowspan="2" class="{{ $pol }} text-center">No</th>
                    <th rowspan="2" class="{{ $pol }} text-left">Jenis</th>
                    <th rowspan="2" class="{{ $pol }} text-left">Kategori</th>
                    <th rowspan="2" class="{{ $pol }} text-left">Sub Kategori</th>
                    <th rowspan="2" class="{{ $pol }} text-center">Label</th>
                    <th rowspan="2" class="{{ $pol }} text-center">SKU</th>
                    <th rowspan="2" class="{{ $pol }} text-left">Nama Produk</th>
                    <th colspan="4" class="{{ $g }} bg-sky-300 text-sky-950">NILAI HARGA BELI(Supplier)</th>
                    <th colspan="2" class="{{ $g }} bg-emerald-300 text-emerald-950">NILAI HARGA JUAL(biMBA Logistik)</th>
                    <th colspan="4" class="{{ $g }} bg-amber-300 text-amber-950">NILAI HARGA JUAL(biMBA Shop)</th>
                    <th rowspan="2" class="{{ $pol }} text-center border-l-2 border-gray-500">Role</th>
                    <th rowspan="2" class="{{ $pol }} text-left">Keterangan (rumus)</th>
                    <th rowspan="2" class="{{ $pol }} text-left">Supplier</th>
                    
                </tr>
                <tr>
                    <th class="{{ $hh }} bg-sky-100 text-right border-l-2 border-gray-500" style="top:36px">Berat</th>
                    <th class="{{ $hh }} bg-sky-100 text-right" style="top:36px">Harga</th>
                    <th class="{{ $hh }} bg-sky-100 text-center" style="top:36px">Isi</th>
                    <th class="{{ $hh }} bg-sky-100 text-center" style="top:36px">Satuan</th>
                                        <th class="{{ $hh }} bg-emerald-100 text-right border-l-2 border-gray-500" style="top:36px">Harga</th>
                    <th class="{{ $hh }} bg-emerald-100 text-right" style="top:36px">Rounded</th>
                    <th class="{{ $hh }} bg-amber-100 text-right border-l-2 border-gray-500" style="top:36px">Berat</th>
                    <th class="{{ $hh }} bg-amber-100 text-right" style="top:36px">Harga Jual</th>
                    <th class="{{ $hh }} bg-amber-100 text-center" style="top:36px">Isi</th>
                    <th class="{{ $hh }} bg-amber-100 text-center" style="top:36px">Satuan Jual</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $p)
                <tr class="border-t hover:bg-gray-50">
                    <td class="text-center">{{ $products->firstItem() + $loop->index }}</td>
                    <td>{{ $p->jenis }}</td>
                    <td>{{ $p->kategori }}</td>
                    <td>{{ $p->sub_kategori }}</td>
                    <td class="text-center">{{ $p->label ?? '-' }}</td>
                    <td class="text-center">{{ $p->sku ?: ($p->label ?: '-') }}</td>
                    <td>{{ $p->name }}</td>
                    @php
                        // Rumus yang dipakai produk ini: dari batch penyesuaian terakhir; belum pernah disesuaikan = rumus 2024 (bawaan)
                        $bt        = $p->hargaBatch;
                        $adaModul  = \App\Modules\Master\Models\Product::adalahModul($p->jenis);
                        $pengali   = $bt ? ($adaModul ? $bt->pengaliModul() : $bt->pengaliLain())
                                         : ($adaModul ? \App\Modules\Master\Models\Product::PENGALI_MODUL : \App\Modules\Master\Models\Product::PENGALI_LAINNYA);
                        $isiHitung = max(1, (int) ($p->isi ?: 1));
                        // Harga (biMBA Logistik) baru berganti setelah ACC Jual
                        $dasar     = $p->dasarHargaLogistik();
                        $pengaliDasar = $dasar['batch']
                            ? ($adaModul ? $dasar['batch']->pengaliModul() : $dasar['batch']->pengaliLain())
                            : ($adaModul ? \App\Modules\Master\Models\Product::PENGALI_MODUL : \App\Modules\Master\Models\Product::PENGALI_LAINNYA);
                        $normal    = $dasar['beli'] > 0 ? (float) $dasar['beli'] * $pengaliDasar : null;
                        $bulatSat  = $p->harga_jual ? (float) $p->harga_jual / $isiHitung : null;
                        $ketRumus  = $bt
                            ? '&times;' . rtrim(rtrim(number_format($pengali, 4, ',', '.'), '0'), ',') . ' · bulat Rp ' . number_format($bt->pembulatan(), 0, ',', '.') . ($bt->no_ra ? ' · ' . e($bt->no_ra) : '')
                            : 'Rumus 2024 &times;' . rtrim(rtrim(number_format($pengali, 4, ',', '.'), '0'), ',');
                    @endphp
                    @php
                        // keterangan di bawah setiap nominal: tahun harga + Tgl Rilis
                        $infoBeli = $p->infoHargaBeli();
                        $infoJual = $p->infoHargaJual();
                        $ket2 = fn (array $i) => new \Illuminate\Support\HtmlString(
                            '<span class="block whitespace-nowrap text-[10px] font-normal leading-tight text-gray-500">Harga ' . e($i['tahun']) . '</span>'
                            . ($i['tahun'] === '2024' ? '' : '<span class="block whitespace-nowrap text-[10px] font-normal leading-tight text-gray-500">Rilis ' . e($i['rilis']) . '</span>')
                        );
                    @endphp
                    {{-- SUPPLIER --}}
                    <td class="text-right bg-sky-50 border-l-2 border-gray-400">{{ $p->berat_satuan ? number_format($p->berat_satuan,4,',','.') : '-' }}</td>
                    <td class="text-right bg-sky-50">
                        Rp {{ $p->harga_beli ? number_format($p->harga_beli) : '-' }}
                        @if($p->harga_beli) {{ $ket2($infoBeli) }} @endif
                    </td>
                    <td class="text-center bg-sky-50">{{ $p->isi_supplier ?: 1 }}</td>
                    <td class="text-center bg-sky-50">{{ $p->satuan }}</td>
                    {{-- LOKAL --}}
                    <td class="text-right bg-emerald-50 border-l-2 border-gray-400">{{ $normal !== null ? number_format($normal, 2, ',', '.') : '-' }}@if($normal !== null) {{ $ket2($dasar['info']) }} @endif</td>
                    <td class="text-right bg-emerald-50">{{ $bulatSat !== null ? number_format($bulatSat, 0, ',', '.') : '-' }}@if($bulatSat !== null) {{ $ket2($infoJual) }} @endif</td>
                    {{-- PUBLISH --}}
                    <td class="text-right bg-amber-50 border-l-2 border-gray-400">{{ $p->berat_paket ? number_format($p->berat_paket,3,',','.') : '-' }}</td>
                    <td class="text-right bg-amber-50">
                        Rp {{ $p->harga_jual ? number_format($p->harga_jual) : '-' }}
                        @if($p->harga_jual) {{ $ket2($infoJual) }} @endif
                        @php
                            $hp = $p->barisHargaTerakhir();
                            $jualLama = $hp ? (float) $hp->harga_jual_sebelum : 0;
                            $jualBaru = (float) $p->harga_jual;
                        @endphp
                        @if($hp && $jualLama > 0 && $jualBaru > 0)
                            @php $persen = ($jualBaru - $jualLama) / $jualLama * 100; @endphp
                            <span title="Harga jual sebelumnya Rp {{ number_format($jualLama) }}"
                                class="block whitespace-nowrap text-[10px] leading-tight {{ $persen >= 0 ? 'text-red-600' : 'text-green-700' }}">
                                {{ $persen >= 0 ? '▲' : '▼' }} {{ number_format(abs($persen), 1, ',', '.') }}%
                            </span>
                        @endif
                    </td>
                    <td class="text-center bg-amber-50">{{ $p->isi }}</td>
                    <td class="text-center bg-amber-50">{{ $p->satuan_jual ?: ($isiHitung > 1 ? 'Paket' : 'Satuan') }}</td>
                    <td class="text-center border-l-2 border-gray-400">
                        <span class="px-3 py-1 rounded-full text-xs font-medium
                            {{ $p->role == 'jual' ? 'bg-green-100 text-green-700' :
                               ($p->role == 'tidak_dijual' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700') }}">
                            {{ ucfirst(str_replace('_', ' ', $p->role ?? '')) }}
                        </span>
                    </td>
                    <td class="text-left text-xs whitespace-nowrap {{ $bt ? 'text-green-700' : 'text-amber-700' }}">{!! $ketRumus !!}</td>
                    <td class="text-left text-xs whitespace-nowrap">{{ $bt?->supplier?->nama_supplier ?: ($p->barisBatchTerakhir?->batch?->supplier?->nama_supplier ?: ($p->namaSupplierRelasi() ?: '-')) }}</td>
                </tr>
                @empty
                <tr><td colspan="20" class="text-center p-8 text-gray-500">Belum ada data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5 flex justify-between items-center">
        <div class="text-sm text-gray-600">
            Menampilkan <b>{{ $products->firstItem() }}</b> - <b>{{ $products->lastItem() }}</b> dari <b>{{ number_format($products->total()) }}</b> data
        </div>
        {{ $products->links() }}
    </div>
</div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {

    const form = $('#filterForm');

    /*
    |--------------------------------------------------------------------------
    | SELECT2
    |--------------------------------------------------------------------------
    */
    $('#filterJenis').select2({ placeholder: 'Cari Jenis...', allowClear: true, width: '200px' });
    $('#filterKategori').select2({ placeholder: 'Cari Kategori...', allowClear: true, width: '200px' });
    $('#filterSubKategori').select2({ placeholder: 'Cari Sub Kategori...', allowClear: true, width: '200px' });
    $('#filterLabel').select2({ placeholder: 'Cari Label...', allowClear: true, width: '200px' });
    $('#filterPerPage').select2({ minimumResultsForSearch: Infinity, width: '120px' });

    /*
    |--------------------------------------------------------------------------
    | AUTO FILTER
    |--------------------------------------------------------------------------
    | Reset dropdown di bawahnya memakai 'change.select2' supaya tidak
    | memicu handler 'change' (mencegah submit berkali-kali).
    */
    $('#filterJenis').on('change', function () {
        $('#filterKategori').val(null).trigger('change.select2');
        $('#filterSubKategori').val(null).trigger('change.select2');
        $('#filterLabel').val(null).trigger('change.select2');
        form.submit();
    });

    $('#filterKategori').on('change', function () {
        $('#filterSubKategori').val(null).trigger('change.select2');
        $('#filterLabel').val(null).trigger('change.select2');
        form.submit();
    });

    $('#filterSubKategori').on('change', function () {
        $('#filterLabel').val(null).trigger('change.select2');
        form.submit();
    });

    $('#filterLabel').on('change', function () {
        form.submit();
    });

    $('#filterPerPage').on('change', function () {
        form.submit();
    });
});
</script>
<script>
(function () {
    // idx = posisi kolom di baris data (0-19); grup menyembunyikan beberapa kolom sekaligus
    const KOLOM = [
        { k: 'no', n: 'No', i: [0] }, { k: 'jenis', n: 'Jenis', i: [1] }, { k: 'kategori', n: 'Kategori', i: [2] },
        { k: 'sub', n: 'Sub Kategori', i: [3] }, { k: 'label', n: 'Label', i: [4] }, { k: 'sku', n: 'SKU', i: [5] },
        { k: 'nama', n: 'Nama Produk', i: [6] },
        { k: 'supplier_harga', n: 'Nilai Harga (Supplier)', i: [7, 8, 9, 10] },
        { k: 'lokal', n: 'Nilai Harga (biMBA-AIUEO) - Lokal', i: [11, 12] },
        { k: 'publish', n: 'Publish', i: [13, 14, 15, 16] },
        { k: 'role', n: 'Role', i: [17] }, { k: 'rumus', n: 'Keterangan (rumus)', i: [18] }, { k: 'supplier', n: 'Supplier', i: [19] },
    ];
    const KUNCI = 'rekapProdukKolomTersembunyi';
    const tabel = document.getElementById('tabelRekap');
    if (!tabel) return;
    let sembunyi = [];
    try { sembunyi = JSON.parse(localStorage.getItem(KUNCI) || '[]'); } catch (e) { sembunyi = []; }

    const POS_BARIS1 = [0, 1, 2, 3, 4, 5, 6, 7, 11, 13, 17, 18, 19]; // th baris 1 -> kolom pertama yang diwakilinya

    function terapkan() {
        const tersembunyi = new Set();
        KOLOM.forEach(c => { if (sembunyi.includes(c.k)) c.i.forEach(i => tersembunyi.add(i)); });
        const baris = tabel.querySelectorAll('thead tr');
        if (baris[0]) Array.from(baris[0].children).forEach((th, p) => { th.style.display = tersembunyi.has(POS_BARIS1[p]) ? 'none' : ''; });
        if (baris[1]) Array.from(baris[1].children).forEach((th, p) => { th.style.display = tersembunyi.has(7 + p) ? 'none' : ''; });
        tabel.querySelectorAll('tbody tr').forEach(tr => {
            if (tr.children.length < 20) return;
            Array.from(tr.children).forEach((td, i) => { td.style.display = tersembunyi.has(i) ? 'none' : ''; });
        });
        document.getElementById('jmlKolom').textContent = sembunyi.length ? '(' + (KOLOM.length - sembunyi.length) + '/' + KOLOM.length + ')' : '';
        try { localStorage.setItem(KUNCI, JSON.stringify(sembunyi)); } catch (e) {}
    }

    const daftar = document.getElementById('daftarKolom');
    KOLOM.forEach(c => {
        const lb = document.createElement('label');
        lb.className = 'flex items-center gap-2 cursor-pointer';
        const cb = document.createElement('input');
        cb.type = 'checkbox'; cb.className = 'w-4 h-4'; cb.dataset.k = c.k; cb.checked = !sembunyi.includes(c.k);
        cb.addEventListener('change', () => {
            sembunyi = cb.checked ? sembunyi.filter(x => x !== c.k) : sembunyi.concat(c.k);
            terapkan();
        });
        lb.appendChild(cb); lb.appendChild(document.createTextNode(c.n));
        daftar.appendChild(lb);
    });

    const panel = document.getElementById('panelKolom');
    document.getElementById('btnKolom').addEventListener('click', () => panel.classList.toggle('hidden'));
    document.getElementById('kolomTutup').addEventListener('click', () => panel.classList.add('hidden'));
    document.getElementById('kolomSemua').addEventListener('click', () => {
        sembunyi = [];
        daftar.querySelectorAll('input').forEach(cb => { cb.checked = true; });
        terapkan();
    });
    document.addEventListener('click', e => { if (!panel.contains(e.target) && !document.getElementById('btnKolom').contains(e.target)) panel.classList.add('hidden'); });

    terapkan();
})();
</script>
@endsection