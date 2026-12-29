@extends('layouts.panel')

@section('title', 'Rekap Penjualan')

@section('content')
@php $perStokis = $perStokis ?? false; $nAwal = $perStokis ? 3 : 5; @endphp
@include('partials.page-header', [
    'title'     => ($perStokis ? 'Rekap Penjualan per Stokis ' : 'Rekap Penjualan ') . $labelTotal,
    'subtitle'  => ! empty($arsip)
        ? 'Rekap tersimpan: angka dibekukan saat rekap dibuat, tidak berubah walau ada order baru.'
        : ($perStokis
            ? 'Jumlah penjualan per Stokis (Nama Unit) untuk setiap bulan, dari halaman Orderan Pusat Jakarta dan Logistik. Filter produk (kategori, jenis, SKU) ikut menyaring barang yang dibeli stokis.'
            : 'Jumlah penjualan per produk untuk setiap bulan, diambil dari halaman Penjualan Jakarta dan Logistik. Atur filter (termasuk Dari Tanggal - Sampai Tanggal), lalu klik Rekap untuk menyimpannya ke Daftar Rekap.'),
    'back'      => route('penjualan.rekap.tahun'),
    'backLabel' => 'Daftar Rekap',
])

@php
    $inp = 'border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#E85D2A]/40';
    $bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $fmtQ = fn ($v) => $v ? '<span class="text-green-700 font-semibold">' . number_format($v, 0, ',', '.') . '</span>' : '-';
    $fmtRata = fn ($v) => $v ? rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') : '-';
@endphp

@if(session('success'))
    <div class="mb-3 px-4 py-2 rounded-xl bg-green-50 text-green-700 text-sm">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-3 px-4 py-2 rounded-xl bg-red-50 text-red-700 text-sm">{{ session('error') }}</div>
@endif

@if(! empty($arsip))
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-center gap-3">
    <div>
        <div class="font-bold text-[#1B2A4A]">{{ $arsip->nama }}</div>
        <div class="text-xs text-gray-500">{{ $namaSumber }} &middot; dibuat {{ \Carbon\Carbon::parse($arsip->created_at)->format('d/m/Y H:i') }} &middot; {{ count($baris) }} produk</div>
    </div>
    <span class="ml-auto flex items-center gap-2">
        <a href="{{ route('penjualan.rekap.arsip.pdf', $arsip->id) }}" target="_blank" class="bg-[#E85D2A] text-white px-4 py-2 rounded-xl text-sm">Unduh PDF</a>
        <a href="{{ route('penjualan.rekap.arsip.excel', $arsip->id) }}" class="bg-green-600 text-white px-4 py-2 rounded-xl text-sm">Unduh Excel</a>
        <form method="POST" action="{{ route('penjualan.rekap.arsip.hapus', $arsip->id) }}" onsubmit="return confirm('Hapus rekap ini?')">
            @csrf @method('DELETE')
            <button class="px-4 py-2 rounded-xl text-sm border border-red-200 text-red-600">Hapus</button>
        </form>
    </span>
</div>
@else
<form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4">
    @php
        $tglDari = ! empty($dariTgl) ? $dariTgl : sprintf('%04d-%02d-01', $tahun, $dari);
        $tglSampai = ! empty($sampaiTgl) ? $sampaiTgl : date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $sampai)));
        $lbl = 'block text-[11px] font-semibold text-gray-500 mb-1';
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-4 gap-x-3 gap-y-3">
        <div>
            <label class="{{ $lbl }}">Dari tanggal</label>
            <input type="date" name="dari_tgl" value="{{ $tglDari }}" class="{{ $inp }} w-full">
        </div>
        <div>
            <label class="{{ $lbl }}">Sampai tanggal</label>
            <input type="date" name="sampai_tgl" value="{{ $tglSampai }}" class="{{ $inp }} w-full">
        </div>
        <div>
            <label class="{{ $lbl }}">Sumber</label>
            <select name="sumber" class="{{ $inp }} w-full">
                <option value="">Semua (Jakarta + Logistik)</option>
                <option value="jakarta" @selected($sumber === 'jakarta')>Jakarta (semua rumah)</option>
                <option value="logistik" @selected($sumber === 'logistik')>Logistik (semua vendor)</option>
                @foreach($sumberList as $k => $def)
                    <option value="{{ $k }}" @selected($sumber === $k)>{{ $def['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">Status order</label>
            <select name="status" class="{{ $inp }} w-full">
                <option value="dibayar" @selected(($statusPilih ?? $status) === 'dibayar')>Hanya yang sudah dibayar</option>
                <option value="excel" @selected(($statusPilih ?? $status) === 'excel')>Seperti Excel stok (dibayar + on-hold / cancel-request Logistik di Shop)</option>
                <option value="semua" @selected(($statusPilih ?? $status) === 'semua')>Semua order (termasuk belum bayar)</option>
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">Tanggal yang dipakai</label>
            <select name="tanggal" class="{{ $inp }} w-full">
                <option value="bayar" @selected($tanggal === 'bayar')>Tanggal bayar</option>
                <option value="pesan" @selected($tanggal === 'pesan')>Tanggal pesan</option>
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">Kategori</label>
            <select name="kategori" class="{{ $inp }} w-full">
                <option value="">Semua kategori</option>
                @foreach($kategoriList as $k) <option value="{{ $k }}" @selected($fKategori === $k)>{{ $k }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">Jenis</label>
            <select name="jenis" class="{{ $inp }} w-full">
                <option value="">Semua jenis</option>
                @foreach($jenisList as $j) <option value="{{ $j }}" @selected($fJenis === $j)>{{ $j }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">Sub kategori</label>
            <select name="sub_kategori" class="{{ $inp }} w-full">
                <option value="">Semua sub kategori</option>
                @foreach($subList as $sk) <option value="{{ $sk }}" @selected($fSub === $sk)>{{ $sk }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">SKU / Label</label>
            <input type="text" name="label" value="{{ $fLabel }}" placeholder="mis. B1A" class="{{ $inp }} w-full">
        </div>
        <div class="md:col-span-3">
            <label class="{{ $lbl }}">Cari</label>
            <input type="text" name="cari" value="{{ $cari }}" placeholder="cari label / SKU / nama produk" class="{{ $inp }} w-full">
        </div>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-3">
        <button class="bg-[#162749] text-white px-5 py-2 rounded-xl text-sm">Terapkan</button>
        <a href="{{ route($perStokis ? 'penjualan.rekap.stokis' : 'penjualan.rekap') }}" class="text-sm text-gray-500">Reset</a>
        <span class="text-xs text-gray-500">{{ count($baris) }} {{ $perStokis ? 'stokis' : 'produk' }} &middot; {{ $namaSumber }}</span>
        <span class="ml-auto flex items-center gap-2">
            @if(! $perStokis)
            <a href="{{ route('penjualan.rekap.pdf', request()->query()) }}" target="_blank" class="bg-[#E85D2A] text-white px-4 py-2 rounded-xl text-sm">Unduh PDF</a>
            @endif
            <a href="{{ route($perStokis ? 'penjualan.rekap.stokis.excel' : 'penjualan.rekap.excel', request()->query()) }}" class="bg-green-600 text-white px-4 py-2 rounded-xl text-sm">Unduh Excel</a>
        </span>
    </div>
</form>

@if(! $perStokis)
<form method="POST" action="{{ route('penjualan.rekap.simpan') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-center gap-3">
    @csrf
    @foreach(request()->query() as $k => $v)
        @if(is_array($v))
            @foreach($v as $vv) <input type="hidden" name="{{ $k }}[]" value="{{ $vv }}"> @endforeach
        @else
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endif
    @endforeach
    <div class="text-sm text-gray-600">Rekap yang akan dibuat: <b>{{ $labelTotal }}</b> &middot; {{ count($baris) }} produk &middot; {{ $namaSumber }}</div>
    <input type="text" name="nama_rekap" maxlength="190" placeholder="Nama rekap (boleh dikosongkan)" class="{{ $inp }} flex-1 min-w-[220px]">
    <button class="bg-[#E85D2A] text-white px-6 py-2 rounded-xl text-sm font-semibold" onclick="return confirm('Buat rekap dari data yang tampil sekarang? Angkanya akan dibekukan.')">Rekap</button>
</form>
@endif
@endif

<div class="bg-white rounded-xl border border-gray-100 px-4 py-2 mb-2 text-[11px] text-gray-600 leading-relaxed">
    <b>Cara membaca angka:</b><br>
    @if($perStokis)
        <span class="text-gray-700"><b>Satu baris = satu Stokis</b> (Nama Unit; nama sama dari Jakarta dan Logistik digabung). Kolom <b>Order</b> = jumlah pesanan. Stokis dengan penjualan terbesar di atas.</span><br>
    @endif
    <span class="text-green-700"><b>angka hijau</b> = jumlah terjual (qty order &times; Isi di Master Produk).</span><br>
    <span class="text-blue-700"><b>Rp</b> (biru, kecil di bawah qty) = nilai penjualan (qty &times; harga jual item order).</span><br>
    Kolom <b>Total</b> = total qty dengan Rp di bawahnya. Baris <b>Total</b> di bawah dihitung dari semua produk yang tampil.<br>
    <span class="text-gray-600">Order dengan Nama Unit <b>Stokis Jakarta Aktif / Pasif</b> (di Jakarta maupun Logistik) tidak dihitung (hanya transfer stok gudang).</span><br>
    <span class="text-gray-600">Sumber <b>Jakarta DLC</b> (transfer ke biMBA DLC) dan <b>Jakarta EBT / INV / BSS</b> tidak ikut pilihan Semua; hanya tampil bila dipilih sendiri pada filter Sumber. Stokis Pasif Sragen (SGN) selalu ikut.</span><br>
    @if(($statusPilih ?? '') === 'excel')
        <span class="text-purple-700"><b>Mode Excel stok</b>: selain order yang sudah dibayar, ikut dihitung order Logistik dari biMBA Shop yang berstatus on-hold atau cancel-request dan belum ada di tabel (transfer Stokis Jakarta tetap tidak dihitung). DLC tidak dihitung sama sekali. Penyesuaian dari Excel (Staterkit dan penjualan di luar aplikasi) ikut dijumlahkan bila sudah diisi (<a href="{{ route('penjualan.rekap.staterkit', ['tahun' => $tahun, 'bulan' => $bulanSatu ?: $dari]) }}" class="underline font-semibold">isi / impor penyesuaian</a>).</span><br>
    @endif
    @if(! empty($sampaiTgl))
        <span class="text-blue-700"><b>Sampai tanggal {{ \Carbon\Carbon::parse($sampaiTgl)->format('d/m/Y') }}</b>: order sesudah tanggal ini tidak dihitung.</span><br>
    @endif
    @if($status === 'dibayar')
        <b class="text-orange-600">Hanya order yang sudah dibayar yang dihitung</b> (status pembayaran SUCCESS, SETTLED, MANUAL, LICENSI atau DEPOSIT; pesanan cancelled, failed, refunded tidak dihitung; on-hold tetap dihitung).
        Tidak dihitung: {{ $ang($tidakOrder) }} order, {{ $ang($tidakQty) }} qty.
    @else
        <b class="text-orange-600">Semua order dihitung</b>, termasuk yang belum dibayar, batal, atau refund.
    @endif
</div>

<div class="flex items-center justify-end gap-2 mb-2 relative">
    <span id="jmlKolRekap" class="text-[11px] text-gray-500"></span>
    <button type="button" id="btnKolRekap" class="bg-white border border-gray-300 text-gray-700 px-3 py-1.5 rounded-xl text-sm hover:bg-gray-50">Kolom &#9662;</button>
    <div id="panelKolRekap" class="hidden absolute right-0 top-full mt-1 z-50 w-64 bg-white border border-gray-300 rounded-xl shadow-lg p-3">
        <div class="flex justify-between text-xs mb-2">
            <button type="button" id="kolRekapSemua" class="text-blue-600 hover:underline">Tampilkan semua</button>
            <button type="button" id="kolRekapTutup" class="text-gray-500 hover:underline">Tutup</button>
        </div>
        <div id="daftarKolRekap" class="space-y-1 text-sm max-h-72 overflow-y-auto"></div>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-auto" style="max-height: 72vh;">
    <table class="min-w-full text-xs" id="tabelRekapPj" data-simpan="rekapKol:{{ $perStokis ? 'stokis' : 'produk' }}">
        <thead class="bg-gray-50 text-gray-600 sticky top-0 z-10">
            <tr>
                <th class="px-2 py-2 text-left" data-kol="no" data-nama="No">No</th>
                @if($perStokis)
                <th class="px-2 py-2 text-left" data-kol="label" data-nama="Stokis (Nama Unit)">Stokis (Nama Unit)</th>
                <th class="px-2 py-2 text-left" data-kol="nama" data-nama="No Cab">No Cab</th>
                @else
                <th class="px-2 py-2 text-left" data-kol="label" data-nama="Label">Label</th>
                <th class="px-2 py-2 text-left" data-kol="nama" data-nama="Nama Produk">Nama Produk</th>
                <th class="px-2 py-2 text-left" data-kol="kategori" data-nama="Kategori">Kategori</th>
                <th class="px-2 py-2 text-left" data-kol="jenis" data-nama="Jenis">Jenis</th>
                @endif
                @foreach($kolBulan as $m) <th class="px-2 py-2 text-right" data-kol="b{{ $m }}" data-nama="{{ $namaBulan[$m] }}">{{ $dari === $sampai ? $namaBulan[$m] : $bln[$m - 1] }}</th> @endforeach
                <th class="px-2 py-2 text-right bg-gray-100" data-kol="total" data-nama="Total (Qty &amp; Rupiah)">Total<br>Qty &amp; Rupiah</th>
                @if($perStokis)
                <th class="px-2 py-2 text-right bg-gray-100" data-kol="order" data-nama="Jumlah Order">Order</th>
                @else
                <th class="px-2 py-2 text-right bg-gray-100" data-kol="rata" data-nama="Rata-rata">Rata-rata</th>
                @endif
            </tr>
        </thead>
        <tbody>
        @forelse($baris as $i => $b)
            <tr class="border-t border-gray-100">
                <td class="px-2 py-1.5" data-kol="no">{{ $i + 1 }}</td>
                <td class="px-2 py-1.5 whitespace-nowrap font-medium" data-kol="label">{{ $b['label'] }}</td>
                <td class="px-2 py-1.5" data-kol="nama">{{ $b['nama'] ?: ($perStokis ? '-' : '') }}</td>
                @unless($perStokis)
                <td class="px-2 py-1.5 whitespace-nowrap" data-kol="kategori">{{ $b['kategori'] ?: '-' }}</td>
                <td class="px-2 py-1.5 whitespace-nowrap" data-kol="jenis">{{ $b['jenis'] ?: '-' }}</td>
                @endunless
                @foreach($kolBulan as $m)
                    <td class="px-2 py-1.5 text-right whitespace-nowrap {{ ($b['bulan'][$m] ?? 0) ? '' : 'text-gray-300' }}" data-kol="b{{ $m }}">
                        {!! $fmtQ($b['bulan'][$m] ?? 0) !!}
                        @if(($b['bulan'][$m] ?? 0) && ($b['rp'][$m] ?? 0))
                            <div class="text-[10px] font-normal text-blue-700">Rp {{ $ang($b['rp'][$m]) }}</div>
                        @endif
                    </td>
                @endforeach
                <td class="px-2 py-1.5 text-right whitespace-nowrap font-semibold bg-gray-50" data-kol="total">{!! $fmtQ($b['total']) !!}
                    @if($b['nilai'])
                        <div class="text-[10px] font-normal text-blue-700">Rp {{ $ang($b['nilai']) }}</div>
                    @endif
                </td>
                @if($perStokis)
                <td class="px-2 py-1.5 text-right whitespace-nowrap bg-gray-50" data-kol="order">{{ ($b['jml_order'] ?? 0) ? $ang($b['jml_order']) : '-' }}</td>
                @else
                <td class="px-2 py-1.5 text-right whitespace-nowrap bg-gray-50" data-kol="rata">{!! $b['rata'] ? '<span class="text-green-700 font-semibold">' . $fmtRata($b['rata']) . '</span>' : '-' !!}
                    @if($b['rata'])
                        <div class="text-[10px] font-normal text-blue-700">Rp {{ $ang($b['rp_rata']) }}</div>
                    @endif
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ ($perStokis ? 5 : 7) + count($kolBulan) }}" class="px-3 py-8 text-center text-gray-400">Belum ada penjualan untuk {{ $labelTotal }}.</td></tr>
        @endforelse
        </tbody>
        @if(count($baris))
        <tfoot class="bg-gray-50 font-semibold sticky bottom-0">
            <tr class="border-t border-gray-300">
                <td colspan="{{ $nAwal }}" id="ftLabelRekap" data-awal="{{ $perStokis ? 'no,label,nama' : 'no,label,nama,kategori,jenis' }}" class="px-2 py-2 text-right">Total</td>
                @foreach($kolBulan as $m)
                    <td class="px-2 py-2 text-right whitespace-nowrap" data-kol="b{{ $m }}">
                        {!! $fmtQ($totalBulan[$m]) !!}
                        @if($totalBulan[$m])
                            <div class="text-[10px] font-normal text-blue-700">Rp {{ $ang($totalRp[$m]) }}</div>
                        @endif
                    </td>
                @endforeach
                <td class="px-2 py-2 text-right whitespace-nowrap bg-gray-100" data-kol="total">{!! $fmtQ(array_sum($totalBulan)) !!}
                    @if($totalNilai)
                        <div class="text-[10px] font-normal text-blue-700">Rp {{ $ang($totalNilai) }}</div>
                    @endif
                </td>
                @if($perStokis)
                <td class="px-2 py-2 text-right whitespace-nowrap bg-gray-100" data-kol="order">{{ $ang($totalOrder ?? 0) }}</td>
                @else
                <td class="px-2 py-2 text-right whitespace-nowrap bg-gray-100" data-kol="rata">{!! $jumlahRata ? '<span class="text-green-700 font-semibold">' . $fmtRata($jumlahRata) . '</span>' : '-' !!}
                    @if($jumlahRata)
                        <div class="text-[10px] font-normal text-blue-700">Rp {{ $ang($totalRpRata) }}</div>
                    @endif
                </td>
                @endif
            </tr>
        </tfoot>
        @endif
    </table>
</div>
<script>
(function () {
    const tabel = document.getElementById('tabelRekapPj');
    if (!tabel) return;
    const kunciSimpan = tabel.dataset.simpan;
    const judul = Array.from(tabel.querySelectorAll('thead th[data-kol]'));
    const daftar = document.getElementById('daftarKolRekap'), panel = document.getElementById('panelKolRekap'), jml = document.getElementById('jmlKolRekap');
    const ft = document.getElementById('ftLabelRekap');
    let sembunyi = [];
    try { sembunyi = JSON.parse(localStorage.getItem(kunciSimpan) || '[]'); } catch (e) { sembunyi = []; }
    if (!Array.isArray(sembunyi)) sembunyi = [];

    function terapkan() {
        tabel.querySelectorAll('[data-kol]').forEach(el => { el.style.display = sembunyi.includes(el.dataset.kol) ? 'none' : ''; });
        if (ft) {
            const awal = ft.dataset.awal.split(',').filter(k => !sembunyi.includes(k)).length;
            if (awal === 0) { ft.style.display = 'none'; } else { ft.style.display = ''; ft.colSpan = awal; }
        }
        jml.textContent = sembunyi.length ? (judul.length - sembunyi.length) + ' dari ' + judul.length + ' kolom tampil' : '';
        try { localStorage.setItem(kunciSimpan, JSON.stringify(sembunyi)); } catch (e) {}
        daftar.querySelectorAll('input').forEach(c => { c.checked = !sembunyi.includes(c.value); });
    }
    judul.forEach(th => {
        const l = document.createElement('label'); l.className = 'flex items-center gap-2 cursor-pointer';
        const c = document.createElement('input'); c.type = 'checkbox'; c.value = th.dataset.kol; c.checked = true;
        c.addEventListener('change', () => {
            sembunyi = c.checked ? sembunyi.filter(k => k !== c.value) : sembunyi.concat([c.value]);
            terapkan();
        });
        l.appendChild(c); l.appendChild(document.createTextNode(th.dataset.nama || th.textContent.trim()));
        daftar.appendChild(l);
    });
    document.getElementById('btnKolRekap').addEventListener('click', e => { e.stopPropagation(); panel.classList.toggle('hidden'); });
    document.getElementById('kolRekapTutup').addEventListener('click', () => panel.classList.add('hidden'));
    document.getElementById('kolRekapSemua').addEventListener('click', () => { sembunyi = []; terapkan(); });
    document.addEventListener('click', e => { if (!panel.contains(e.target)) panel.classList.add('hidden'); });
    terapkan();
})();
</script>
@endsection
