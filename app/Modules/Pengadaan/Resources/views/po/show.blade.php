@extends('layouts.panel')

@section('title', 'Detail PO')

@section('content')

@php
    $rinci = app(\App\Modules\Pengadaan\Services\PoSelisih::class)->untuk($po);
    $ang = fn ($v) => number_format((float) $v, 0, ',', '.');
    $siap = $rinci['siap'];
    $bolehKelola = auth()->check() && (auth()->user()->hasModule('suplier') || auth()->user()->hasModule('pembelian'));
    $siapTerima = \App\Modules\Pengadaan\Services\PoSelisih::siapTerima();
@endphp

<div class="bg-white p-6 rounded-2xl shadow">

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
        <div>
            <h2 class="text-xl font-bold">Purchase Order #{{ $po->id }}
                <span class="{{ $rinci['status'][1] }} text-white text-xs px-3 py-1 rounded align-middle ml-2">{{ $rinci['status'][0] }}</span>
            </h2>
            <p><b>Supplier:</b> {{ $po->supplier->nama_supplier ?? $po->supplier->name ?? '-' }}</p>
            <p><b>Tanggal:</b> {{ $po->date }}</p>
            @if(! empty($po->quotation_id))
                <p><b>Dari:</b> <a href="{{ route('quotation.show', $po->quotation_id) }}" class="text-blue-700 underline">Purchase Request #{{ $po->quotation_id }}</a></p>
            @endif
            <div class="mt-2 flex gap-2">
                <a href="{{ route('po.pdf', $po->id) }}" target="_blank" class="bg-red-600 text-white px-3 py-1 rounded text-sm">Cetak PDF</a>
                <a href="{{ route('po.excel', $po->id) }}" class="bg-emerald-600 text-white px-3 py-1 rounded text-sm">Unduh Excel</a>
            </div>
        </div>

        @if($siap && $bolehKelola)
        <div class="flex flex-wrap items-center gap-2">
            @if($siapTerima)
                <a href="{{ route('penerimaan-barang.dari-po', ['po' => $po->id]) }}" class="bg-green-600 hover:bg-green-700 text-white px-4 py-1.5 rounded-lg text-sm font-semibold">
                    {{ collect($rinci['baris'])->sum('terima') > 0 ? '+ Terima susulan' : '+ Terima barang' }}
                </a>
            @endif
            <form method="POST" action="{{ route('po.no-quot', $po->id) }}" class="flex items-center gap-2">
                @csrf
                <label class="text-sm text-gray-600">No. Quot.</label>
                <input type="text" name="no_quot" value="{{ $po->no_quot }}" placeholder="mis. 879" maxlength="30" class="border rounded-lg px-3 py-1.5 text-sm w-28">
                <button class="bg-gray-700 text-white px-3 py-1.5 rounded-lg text-sm">Simpan</button>
            </form>
            <form method="POST" action="{{ route('po.tautkan-otomatis', $po->id) }}">
                @csrf
                <button class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-sm" title="Tautkan penerimaan yang keterangannya memuat Quot. + nomor di samping dan labelnya sama dengan barang PO">Tautkan otomatis dari No. Quot.</button>
            </form>
        </div>
        @endif
    </div>

    @unless($siap)
        <div class="mb-4 p-3 bg-yellow-100 text-yellow-800 rounded text-sm">Kolom tautan penerimaan belum ada. Jalankan <code>php artisan migrate</code>.</div>
    @endunless

@php
    $adaTerima = collect($rinci['baris'])->sum('terima') > 0;
    $sisaTotal = (int) collect($rinci['baris'])->sum('sisa');
    $pengajuan = \Illuminate\Support\Facades\Schema::hasTable('po_pengajuan_lebih')
        ? \App\Modules\Pengadaan\Models\PoPengajuanLebih::with('item.product')->whereIn('purchase_order_item_id', $po->items->pluck('id'))->latest('id')->get()
        : collect();
    $kirim = collect($rinci['baris'])->flatMap(function ($b) {
        return $b['tautan']->where('batal', false)->map(fn ($t) => ['t' => $t, 'nama' => $b['item']->product->name ?? $b['label']]);
    })->groupBy(fn ($x) => $x['t']->tanggal->format('Y-m-d') . '|' . ($x['t']->no_faktur ?? '') . '|' . ($x['t']->no_surat_jalan ?? ''))->sortKeys()->values();
@endphp

    @if($adaTerima)
        <div class="mb-3 p-3 rounded text-sm {{ $sisaTotal > 0 ? 'bg-yellow-50 border border-yellow-200 text-yellow-800' : 'bg-green-50 border border-green-200 text-green-800' }}">
            @if($sisaTotal > 0)
                <b>Penerimaan belum selesai.</b> Masih menunggu kiriman susulan dari supplier, total sisa {{ $ang($sisaTotal) }}. Catat kiriman susulan lewat tombol <b>+ Terima susulan</b> (faktur dan surat jalan baru).
            @else
                <b>Penerimaan selesai.</b> Semua barang pada PO ini sudah diterima.
            @endif
        </div>
    @endif

    @if($kirim->isNotEmpty())
        <div class="mb-4">
            <div class="text-sm font-semibold text-gray-700 mb-1">Pengiriman dari supplier ({{ $kirim->count() }})</div>
            <table class="w-full border text-xs">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="p-2 text-left">Kiriman</th>
                        <th class="p-2 text-left">Tanggal</th>
                        <th class="p-2 text-left">No. Faktur</th>
                        <th class="p-2 text-left">No. Surat Jalan</th>
                        <th class="p-2 text-left">Barang</th>
                        <th class="p-2 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($kirim as $i => $grup)
                    @php $t0 = $grup->first()['t']; @endphp
                    <tr class="border-t">
                        <td class="p-2 whitespace-nowrap">ke-{{ $i + 1 }}</td>
                        <td class="p-2 whitespace-nowrap">{{ $t0->tanggal->format('d/m/Y') }}</td>
                        <td class="p-2 whitespace-nowrap">{{ $t0->no_faktur ?: '-' }}</td>
                        <td class="p-2 whitespace-nowrap">{{ $t0->no_surat_jalan ?: '-' }}</td>
                        <td class="p-2">{{ $grup->pluck('nama')->unique()->join(', ') }}</td>
                        <td class="p-2 text-right whitespace-nowrap">{{ $ang($grup->sum(fn ($x) => $x['t']->jumlah)) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($pengajuan->isNotEmpty())
        <div class="mb-4">
            <div class="text-sm font-semibold text-gray-700 mb-1">Kelebihan pengiriman (diajukan ke supplier)</div>
            @foreach($pengajuan as $g)
                @php [$stTeks, $stKelas] = $g->labelStatus(); @endphp
                <div class="border rounded-lg p-3 mb-2 text-sm bg-white">
                    <div class="flex flex-wrap items-center gap-2">
                        <b>{{ $g->item->product->name ?? '-' }}</b>
                        <span class="text-gray-500">({{ $g->item->product->label ?? '-' }})</span>
                        <span>lebih <b>{{ $ang($g->qty) }}</b></span>
                        <span class="{{ $stKelas }} text-white text-xs px-2 py-0.5 rounded">{{ $stTeks }}</span>
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $g->tanggal->format('d/m/Y') }} &middot; Faktur {{ $g->no_faktur ?: '-' }} &middot; Surat jalan {{ $g->no_surat_jalan ?: '-' }}
                        @if($g->catatan) &middot; {{ $g->catatan }} @endif
                    </div>
                    @if($bolehKelola && $siapTerima)
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            @if($g->status === 'diajukan')
                                <form method="POST" action="{{ route('po.pengajuan.setuju', $g->id) }}" class="flex items-center gap-1">
                                    @csrf
                                    <input type="text" name="catatan" maxlength="200" placeholder="Catatan (opsional)" class="border rounded-lg px-2 py-1 text-xs w-44">
                                    <button class="bg-blue-600 text-white px-3 py-1 rounded-lg text-xs" onclick="return confirm('Supplier sudah menyetujui kelebihan ini?')">Disetujui supplier</button>
                                </form>
                                <form method="POST" action="{{ route('po.pengajuan.tolak', $g->id) }}">
                                    @csrf
                                    <button class="bg-gray-600 text-white px-3 py-1 rounded-lg text-xs" onclick="return confirm('Supplier menolak kelebihan ini (barang dikembalikan)?')">Ditolak supplier</button>
                                </form>
                            @elseif($g->status === 'disetujui')
                                <form method="POST" action="{{ route('po.pengajuan.buat', $g->id) }}">
                                    @csrf
                                    <button class="bg-green-600 text-white px-3 py-1 rounded-lg text-xs" onclick="return confirm('Buat penerimaan baru tanpa PO untuk kelebihan ini?')">Buat penerimaan tanpa PO</button>
                                </form>
                            @endif
                            @if(in_array($g->status, ['diajukan', 'ditolak'], true))
                                <form method="POST" action="{{ route('po.pengajuan.hapus', $g->id) }}" onsubmit="return confirm('Hapus pengajuan ini?')">
                                    @csrf
                                    <button class="text-red-600 underline text-xs">Hapus</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <table class="w-full border mt-2 text-sm">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Barang</th>
                <th class="p-2 text-right">Harga</th>
                <th class="p-2 text-right">Pesan</th>
                <th class="p-2 text-right">Diterima</th>
                <th class="p-2 text-right">Sisa</th>
                <th class="p-2 text-right">Lebih</th>
                <th class="p-2 text-left">Status</th>
                <th class="p-2 text-right">Subtotal</th>
            </tr>
        </thead>

        <tbody>
            @foreach($rinci['baris'] as $b)
                @php $item = $b['item']; @endphp
                <tr class="border-t">
                    <td class="p-2">
                        <div class="font-medium">{{ $item->product->name ?? '-' }}</div>
                        <div class="text-xs text-gray-500">{{ $b['label'] ?: '-' }}</div>
                    </td>
                    <td class="p-2 text-right">Rp {{ $ang($item->price) }}</td>
                    <td class="p-2 text-right">{{ $ang($b['pesan_total']) }}
                        @if($b['tambahan'] > 0)
                            <div class="text-[10px] font-normal text-purple-700">{{ $ang($b['pesan']) }} + tambahan {{ $ang($b['tambahan']) }}</div>
                        @endif
                    </td>
                    <td class="p-2 text-right font-semibold">{{ $ang($b['terima']) }}
                        @if($b['terima_gr'] > 0 && $b['terima_pb'] > 0)
                            <div class="text-[10px] font-normal text-gray-500">GR {{ $ang($b['terima_gr']) }} + Penerimaan {{ $ang($b['terima_pb']) }}</div>
                        @endif
                        @if($b['extra'] > 0)
                            <div class="text-[10px] font-normal text-green-700">termasuk extra {{ $ang($b['extra']) }}</div>
                        @endif
                        @if($b['retur'] > 0)
                            <div class="text-[10px] font-normal text-orange-700">retur {{ $ang($b['retur']) }}</div>
                        @endif
                    </td>
                    <td class="p-2 text-right {{ $b['sisa'] > 0 ? 'text-yellow-700 font-semibold' : 'text-gray-400' }}">{{ $b['sisa'] > 0 ? $ang($b['sisa']) : '-' }}
                        @if($b['tutup'] > 0)
                            <div class="text-[10px] font-normal text-blue-700">ditutup {{ $ang($b['tutup']) }}</div>
                        @endif
                    </td>
                    <td class="p-2 text-right {{ $b['lebih'] > 0 ? 'text-red-600 font-semibold' : 'text-gray-400' }}">{{ $b['lebih'] > 0 ? $ang($b['lebih']) : '-' }}</td>
                    <td class="p-2"><span class="{{ $b['kelas'] }} text-white text-xs px-2 py-1 rounded whitespace-nowrap">{{ $b['status'] }}</span></td>
                    <td class="p-2 text-right">Rp {{ $ang($item->subtotal) }}</td>
                </tr>

                @if($siap)
                <tr class="border-t bg-gray-50/60">
                    <td colspan="8" class="p-3">
                        {{-- Penerimaan yang sudah ditautkan --}}
                        <div class="text-xs font-semibold text-gray-600 mb-1">Penerimaan pada barang ini ({{ $b['tautan']->count() }})</div>
                        @if($b['tautan']->isEmpty())
                            <div class="text-xs text-gray-400 mb-2">Belum ada penerimaan yang ditautkan.</div>
                        @else
                            <table class="w-full text-xs mb-2">
                                @foreach($b['tautan'] as $t)
                                    <tr class="border-t border-gray-200 {{ $t->batal ? 'text-gray-400 line-through' : '' }}">
                                        <td class="py-1 pr-3 whitespace-nowrap">{{ $t->tanggal->format('d/m/Y') }}</td>
                                        <td class="py-1 pr-3 whitespace-nowrap">{{ $t->no_faktur ?: '-' }}</td>
                                        <td class="py-1 pr-3 text-right whitespace-nowrap">{{ $ang($t->jumlah) }}</td>
                                        <td class="py-1 pr-3">{{ $t->keterangan ?: '-' }}</td>
                                        <td class="py-1 text-right">
                                            @if($bolehKelola)
                                            <form method="POST" action="{{ route('po.lepas', [$po->id, $t->id]) }}" onsubmit="return confirm('Lepas tautan penerimaan ini dari PO?')">
                                                @csrf <button class="text-red-600 underline">Lepas</button>
                                            </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        @if($bolehKelola)
                        <div class="flex flex-wrap gap-4">
                            {{-- Catat penerimaan: lewat tombol + Terima barang / + Terima susulan di atas --}}

                            {{-- Tautkan penerimaan lain --}}
                            @if($b['kandidat']->isNotEmpty())
                            <details class="text-xs">
                                <summary class="cursor-pointer text-blue-700 underline">Tautkan penerimaan lain ({{ $b['kandidat']->count() }} belum ditautkan, label {{ $b['label'] }})</summary>
                                <form method="POST" action="{{ route('po.tautkan', $po->id) }}" class="mt-2 border rounded-lg p-2 bg-white max-h-64 overflow-auto">
                                    @csrf
                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                    @foreach($b['kandidat'] as $k)
                                        <label class="flex items-start gap-2 py-0.5">
                                            <input type="checkbox" name="ids[]" value="{{ $k->id }}" class="mt-0.5">
                                            <span>{{ $k->tanggal->format('d/m/Y') }} &middot; {{ $k->no_faktur ?: '-' }} &middot; <b>{{ $ang($k->jumlah) }}</b> &middot; {{ $k->keterangan ?: '-' }}</span>
                                        </label>
                                    @endforeach
                                    <button class="mt-2 bg-blue-600 text-white px-3 py-1 rounded-lg">Tautkan yang dicentang</button>
                                </form>
                            </details>
                            @endif

                            {{-- Tutup kurang / buka kembali --}}
                            @if($b['tutup'] > 0)
                                <form method="POST" action="{{ route('po.buka', $item->id) }}" class="text-xs">
                                    @csrf
                                    <span class="text-blue-700">Ditutup kurang {{ $ang($b['tutup']) }}: {{ $item->alasan_tutup }}</span>
                                    <button class="ml-2 text-red-600 underline">Buka kembali</button>
                                </form>
                            @elseif($b['sisa'] > 0 && $b['terima'] > 0)
                                <form method="POST" action="{{ route('po.tutup', $item->id) }}" class="flex flex-wrap items-center gap-2 text-xs">
                                    @csrf
                                    <input type="text" name="alasan" required maxlength="250" placeholder="Alasan, mis. supplier tidak sanggup kirim susulan" class="border rounded-lg px-2 py-1 w-72">
                                    <button class="bg-gray-700 text-white px-3 py-1 rounded-lg" onclick="return confirm('Tutup sisa {{ $ang($b['sisa']) }} sebagai kurang? Sisa itu dibatalkan.')">Tutup kurang ({{ $ang($b['sisa']) }})</button>
                                </form>
                            @endif
                        </div>
                        @endif

                        {{-- Keputusan kelebihan --}}
                        @if($rinci['siapKelebihan'])
                            @if($b['keputusan']->isNotEmpty())
                                <div class="mt-3 text-xs font-semibold text-gray-600 mb-1">Keputusan kelebihan</div>
                                @foreach($b['keputusan'] as $k)
                                    <div class="border border-gray-200 rounded-lg bg-white p-2 mb-1 text-xs">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold
                                                {{ $k->jenis === 'extra' ? 'text-green-700' : ($k->jenis === 'ditagih' ? 'text-purple-700' : 'text-orange-700') }}">{{ $k->labelJenis() }} {{ $ang($k->qty) }}</span>
                                            @if($k->jenis === 'ditagih')
                                                <span class="text-gray-500">&times; Rp {{ $ang($k->harga) }} = Rp {{ $ang($k->qty * $k->harga) }}</span>
                                                @if($k->no_tagihan)
                                                    <span class="px-2 py-0.5 rounded bg-green-100 text-green-700">Sudah ditagih</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-700">Menunggu tagihan supplier</span>
                                                @endif
                                            @endif
                                            @if($k->catatan) <span class="text-gray-500">&middot; {{ $k->catatan }}</span> @endif
                                            @if($bolehKelola)
                                            <form method="POST" action="{{ route('po.batal-putusan', $k->id) }}" class="ml-auto" onsubmit="return confirm('Batalkan keputusan ini? Kelebihan kembali menunggu keputusan.')">
                                                @csrf <button class="text-red-600 underline">Batalkan</button>
                                            </form>
                                            @endif
                                        </div>
                                        @if($k->jenis === 'ditagih')
                                            @if($k->no_tagihan)
                                                <div class="mt-1 text-gray-600">Tagihan supplier <b>{{ $k->no_tagihan }}</b>
                                                    @if($k->tgl_tagihan) &middot; {{ $k->tgl_tagihan->format('d/m/Y') }} @endif
                                                    &middot; Rp {{ $ang($k->nilai_tagihan) }}</div>
                                            @endif
                                            @if($bolehKelola)
                                            <form method="POST" action="{{ route('po.tagihan', $k->id) }}" class="mt-1 flex flex-wrap items-center gap-2">
                                                @csrf
                                                <input type="text" name="no_tagihan" value="{{ $k->no_tagihan }}" required maxlength="60" placeholder="No. tagihan supplier" class="border rounded-lg px-2 py-1 w-44">
                                                <input type="number" name="nilai_tagihan" value="{{ $k->nilai_tagihan ?? ($k->qty * $k->harga) }}" required min="0" step="any" class="border rounded-lg px-2 py-1 w-36">
                                                <input type="date" name="tgl_tagihan" value="{{ optional($k->tgl_tagihan)->format('Y-m-d') }}" class="border rounded-lg px-2 py-1">
                                                <button class="bg-purple-600 text-white px-3 py-1 rounded-lg">{{ $k->no_tagihan ? 'Perbarui tagihan' : 'Catat tagihan' }}</button>
                                            </form>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            @endif

                            @if($b['lebih'] > 0)
                                <div class="mt-2 text-xs text-red-700 font-semibold">Kelebihan {{ $ang($b['lebih']) }} menunggu keputusan.</div>
                                @if($bolehKelola)
                                <form method="POST" action="{{ route('po.putuskan', $item->id) }}" class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                    @csrf
                                    <select name="jenis" required class="border rounded-lg px-2 py-1">
                                        <option value="">Pilih keputusan...</option>
                                        <option value="extra">Extra (gratis, tanpa tagihan)</option>
                                        <option value="ditagih">Tambahan ditagih supplier</option>
                                        <option value="retur">Retur (dikembalikan)</option>
                                    </select>
                                    <input type="number" name="qty" value="{{ $b['lebih'] }}" min="1" max="{{ $b['lebih'] }}" required class="border rounded-lg px-2 py-1 w-28" title="Jumlah">
                                    <input type="number" name="harga" value="{{ (float) $item->price }}" min="0" step="any" class="border rounded-lg px-2 py-1 w-32" title="Harga per unit (hanya untuk Tambahan ditagih)">
                                    <input type="text" name="catatan" maxlength="250" placeholder="Catatan (opsional)" class="border rounded-lg px-2 py-1 w-56">
                                    <button class="bg-red-600 text-white px-3 py-1 rounded-lg">Simpan keputusan</button>
                                </form>
                                <div class="text-[10px] text-gray-500 mt-0.5">Harga per unit dipakai untuk Tambahan ditagih; bisa disesuaikan dengan harga di tagihan supplier.</div>
                                @endif
                            @endif
                        @elseif($b['lebih'] > 0)
                            <div class="mt-2 text-xs text-red-700">Kelebihan {{ $ang($b['lebih']) }} menunggu keputusan (jalankan <code>php artisan migrate</code> untuk mengaktifkan pilihan keputusan).</div>
                        @endif
                    </td>
                </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <h3 class="text-right mt-4 text-lg font-bold">
        Total: Rp {{ number_format($po->total) }}
    </h3>
    @if($rinci['nilaiTambahan'] > 0)
        <div class="text-right text-sm text-purple-700">
            + Tambahan ditagih: Rp {{ $ang($rinci['nilaiTambahan']) }}
            @if($rinci['menungguTagihan'] > 0) ({{ $rinci['menungguTagihan'] }} menunggu tagihan supplier) @endif
            = <b>Rp {{ $ang($po->total + $rinci['nilaiTambahan']) }}</b>
        </div>
    @endif
    <a href="{{ route('po.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg">← Kembali</a>

</div>

@endsection
