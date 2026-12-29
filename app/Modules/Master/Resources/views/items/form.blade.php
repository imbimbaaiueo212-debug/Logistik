@extends('layouts.panel')

@section('title', $item->exists ? 'Edit Item' : (!empty($supplier) ? 'Tambah Produk Baru' : 'Tambah Item'))

@section('content')
<div class="bg-white rounded-2xl shadow p-8 max-w-4xl mx-auto">
    <h2 class="text-2xl font-semibold mb-1">{{ $item->exists ? 'Edit Item' : (!empty($supplier) ? 'Tambah Produk Baru' : 'Tambah Item') }}</h2>
    @if(!empty($supplier) && $item->exists)
        <p class="text-sm text-gray-500 mb-6">Koreksi data produk milik <b>{{ $supplier->nama_supplier }}</b>. Harga tidak diubah di sini; harga lewat Quotation.</p>
    @elseif(!empty($supplier))
        <p class="text-sm text-gray-500 mb-6">Produk baru untuk <b>{{ $supplier->nama_supplier }}</b>. Produk otomatis didaftarkan ke supplier ini dan menunggu persetujuan admin sebelum masuk Produk.</p>
    @else
        <p class="text-sm text-gray-500 mb-6">Item baru menunggu persetujuan admin; setelah disetujui masuk ke Rekap Produk Master. Pilih supplier agar produk langsung terdaftar di supplier itu, dan isi Harga Beli awalnya.</p>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <form action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($item->exists) @method('PUT') @endif
        @if(!empty($supplier)) <input type="hidden" name="supplier_id" value="{{ $supplier->id }}"> <input type="hidden" name="dari_supplier" value="1"> @endif
        <input type="hidden" name="kembali" value="{{ old('kembali', url()->previous()) }}">

        <div class="space-y-6">
            @php
                // supplier + harga beli awal hanya untuk Item yang belum disetujui (baru, menunggu, atau ditolak)
                $statusItem = $item->exists ? ($item->persetujuan ?? 'disetujui') : 'baru';
                $bolehAjukan = in_array($statusItem, ['baru', 'menunggu', 'ditolak'], true) && ($item->exists ? \App\Modules\Master\Models\Item::persetujuanAktif() : true);
                $supplierTerpilih = old('supplier_id', $item->exists ? $item->supplier_id : null);
            @endphp

            @if($statusItem === 'ditolak')
            <div class="rounded-xl border-2 border-red-300 bg-red-50 p-4 text-sm text-red-800">
                <b>Ditolak admin.</b> Alasan: {{ $item->catatan_persetujuan ?: '-' }}<br>
                Perbaiki data di bawah, lalu klik Simpan untuk mengajukan ulang.
            </div>
            @elseif($statusItem === 'menunggu')
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">Item ini menunggu persetujuan admin. Data masih bisa diperbaiki.</div>
            @endif

            @if($bolehAjukan)
            <div class="rounded-xl border-2 border-amber-300 bg-amber-50/60 p-5 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium mb-1">Supplier @if(empty($supplier))<span class="text-gray-400 font-normal">(boleh kosong)</span>@endif</label>
                    @if(!empty($supplier))
                        <div class="w-full border border-gray-200 bg-gray-100 rounded-lg px-4 py-2.5">{{ $supplier->kode_supplier }} - {{ $supplier->nama_supplier }}</div>
                    @else
                        <select name="supplier_id" id="supplier_id" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 bg-white">
                            <option value="">- Tanpa supplier -</option>
                            @foreach(($daftarSupplier ?? []) as $s)
                                <option value="{{ $s->id }}" @selected((string) $supplierTerpilih === (string) $s->id)>{{ $s->kode_supplier }} - {{ $s->nama_supplier }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Harga Beli (Rp per satuan supplier)</label>
                    <input type="number" min="0" step="any" name="harga_supplier" id="harga_supplier" value="{{ old('harga_supplier', $item->exists ? $item->harga_beli_awal : null) }}" placeholder="0" class="w-full border border-gray-300 rounded-lg px-4 py-2.5">
                    <small class="text-gray-600">Harga Beli awal produk baru. Harga Jual dihitung otomatis dengan rumus saat admin menyetujui. Produk baru tidak lewat Quotation.</small>
                </div>
                @if(\App\Modules\Master\Models\Item::wadahAktif())
                <div>
                    <label class="block text-sm font-medium mb-1">Harga di bukti (Rp)</label>
                    <input type="number" min="0" step="any" name="harga_bukti" value="{{ old('harga_bukti', $item->exists && $item->harga_bukti !== null ? (float) $item->harga_bukti : null) }}" placeholder="Sama dengan Harga Beli" class="w-full border border-gray-300 rounded-lg px-4 py-2.5">
                    <small class="text-gray-600">Ketik harga persis seperti di file bukti. Admin diberi peringatan bila beda dari Harga Beli.</small>
                </div>
                @endif
                @if(\App\Modules\Master\Models\Item::wadahAktif())
                @php $buktiWadah = \App\Modules\Master\Models\Item::buktiWadah(); @endphp
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Upload Bukti <span class="text-red-600">*</span> <span class="text-gray-400 font-normal">(PDF/JPG/PNG, maks 5 MB)</span></label>
                    <input type="file" name="bukti" id="bukti_file" accept=".pdf,.jpg,.jpeg,.png" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 bg-white">
                    <small id="bukti_info" class="block mt-1 text-gray-600"></small>
                </div>
                <div id="bukti_notif" class="md:col-span-2 hidden p-3 bg-red-50 border border-red-300 text-red-700 rounded-xl text-sm"></div>
                <script>
                (function () {
                    const wadah = @json($buktiWadah);
                    const tglAwal = @json($item->exists ? $item->tanggal_wadah : null);
                    function tanggal() { const t = document.querySelector('[name=tanggal_rilis]'); return ((t && t.value) || tglAwal || '').substring(0, 10); }
                    function status() { const t = tanggal(); return { t: t, ada: t && wadah[t] }; }
                    function cek() {
                        const file = document.getElementById('bukti_file'), info = document.getElementById('bukti_info'), st = status();
                        file.required = false;
                        if (!st.t) { info.textContent = 'Isi Tanggal Rilis dulu. Satu bukti berlaku untuk semua Item dengan Tanggal Rilis yang sama.'; info.className = 'block mt-1 text-gray-600'; }
                        else if (st.ada) { info.innerHTML = 'Tanggal rilis ini sudah punya bukti (<b></b>). Tidak perlu upload lagi; upload hanya untuk mengganti.'; info.querySelector('b').textContent = st.ada.nama || 'file'; info.className = 'block mt-1 text-green-700'; }
                        else { info.textContent = 'Tanggal rilis ini belum punya bukti: WAJIB upload (daftar harga beli yang disetujui). Cukup sekali untuk semua Item tanggal ini.'; info.className = 'block mt-1 text-red-600'; }
                    }
                    document.addEventListener('DOMContentLoaded', function () {
                        const tgl = document.querySelector('[name=tanggal_rilis]'), file = document.getElementById('bukti_file'), form = file.closest('form'), notif = document.getElementById('bukti_notif');
                        if (tgl) { tgl.addEventListener('change', cek); tgl.addEventListener('input', cek); }
                        file.addEventListener('change', function () { notif.classList.add('hidden'); });
                        form.addEventListener('submit', function (e) {
                            const st = status();
                            if (!st.ada && !file.files.length) {
                                e.preventDefault();
                                notif.textContent = st.t
                                    ? 'Belum bisa disimpan: bukti harga beli untuk tanggal rilis ' + st.t.split('-').reverse().join('/') + ' belum ada. Upload file bukti dulu (PDF/JPG/PNG).'
                                    : 'Belum bisa disimpan: isi Tanggal Rilis dan upload file bukti harga beli dulu.';
                                notif.classList.remove('hidden');
                                notif.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        });
                        cek();
                    });
                })();
                </script>
                @elseif(\App\Modules\Master\Models\Item::buktiAktif())
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Upload Bukti <span class="text-red-600">*</span> <span class="text-gray-400 font-normal">(PDF/JPG/PNG, maks 5 MB)</span></label>
                    <input type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 bg-white" @if(!$item->bukti_path) required @endif>
                </div>
                @endif
            </div>
            @elseif($item->exists && !empty($supplier))
            <div class="rounded-xl border-2 border-amber-300 bg-amber-50/60 p-5">
                <label class="block text-sm font-medium mb-1">Supplier</label>
                <div class="w-full border border-gray-200 bg-gray-100 rounded-lg px-4 py-2.5">{{ $supplier->kode_supplier }} - {{ $supplier->nama_supplier }}</div>
            </div>
            @endif

            @if($bolehAjukan)
                @include('master::items._rumus_jual', ['nmPengali' => 'pengali_jual', 'nmBulat' => 'pembulatan_jual', 'pengali' => old('pengali_jual', $item->exists ? $item->pengali_jual : null), 'bulat' => old('pembulatan_jual', $item->exists ? $item->pembulatan_jual : null)])
            @endif

            @php
                $f = fn ($n) => old($n, $item->{$n});
                $in = 'w-full border border-gray-300 rounded-lg px-4 py-2.5';
                // wajib: item baru semua; item lama hanya yang sebelumnya sudah terisi
                $wj = fn ($n) => (! $item->exists || filled($item->{$n}));
                $bintang = fn ($n) => $wj($n) ? '<span class="text-red-500">*</span>' : '';
                $req = fn ($n) => $wj($n) ? 'required' : '';
                $lb = 'block text-sm font-medium mb-1';
            @endphp

            {{-- DATA PRODUK --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="{{ $lb }}">Nama Produk <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ $f('name') }}" required class="{{ $in }}">
                </div>
                <div>
                    <label class="{{ $lb }}">Label @unless($item->exists)<span class="text-red-500">*</span>@endunless</label>
                    <input type="text" name="label" value="{{ $f('label') }}" {{ $item->exists ? '' : 'required' }} class="{{ $in }}">
                    <small class="text-gray-500">Kunci unik produk (dipakai Import dan Quotation).</small>
                </div>
                <div>
                    <label class="{{ $lb }}">SKU {!! $bintang('sku') !!}</label>
                    <input type="text" name="sku" value="{{ $f('sku') }}" {{ $req('sku') }} class="{{ $in }}">
                </div>
                <div>
                    <label class="{{ $lb }}">Jenis {!! $bintang('jenis') !!}</label>
                    <input type="text" name="jenis" value="{{ $f('jenis') }}" list="opsi-jenis" autocomplete="off" {{ $req('jenis') }} class="{{ $in }}" placeholder="Pilih atau ketik">
                    <datalist id="opsi-jenis">@foreach($opsi['jenis'] as $v)<option value="{{ $v }}">@endforeach</datalist>
                </div>
                <div>
                    <label class="{{ $lb }}">Kategori {!! $bintang('kategori') !!}</label>
                    <input type="text" name="kategori" value="{{ $f('kategori') }}" list="opsi-kategori" autocomplete="off" {{ $req('kategori') }} class="{{ $in }}" placeholder="Pilih atau ketik">
                    <datalist id="opsi-kategori">@foreach($opsi['kategori'] as $v)<option value="{{ $v }}">@endforeach</datalist>
                </div>
                <div class="md:col-span-2">
                    <label class="{{ $lb }}">Sub Kategori {!! $bintang('sub_kategori') !!}</label>
                    <input type="text" name="sub_kategori" value="{{ $f('sub_kategori') }}" list="opsi-sub" autocomplete="off" {{ $req('sub_kategori') }} class="{{ $in }}" placeholder="Pilih atau ketik">
                    <datalist id="opsi-sub">@foreach($opsi['sub_kategori'] as $v)<option value="{{ $v }}">@endforeach</datalist>
                </div>
            </div>

            {{-- DATA SUPPLIER --}}
            <div class="rounded-xl border-2 border-sky-300 bg-sky-50/50 p-5">
                <div class="font-semibold text-sky-900 mb-3">Data Supplier</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="{{ $lb }}">Satuan {!! $bintang('satuan') !!}</label>
                        <input type="text" name="satuan" value="{{ $f('satuan') }}" list="opsi-satuan" autocomplete="off" {{ $req('satuan') }} class="{{ $in }}" placeholder="Pilih atau ketik">
                        <datalist id="opsi-satuan">@foreach($opsi['satuan'] as $v)<option value="{{ $v }}">@endforeach</datalist>
                    </div>
                    <div>
                        <label class="{{ $lb }}">Isi {!! $bintang('isi') !!}</label>
                        <input type="number" min="1" name="isi" value="{{ $f('isi') }}" {{ $req('isi') }} class="{{ $in }}">
                    </div>
                    <div>
                        <label class="{{ $lb }}">Berat Satuan (kg)</label>
                        <input type="number" step="any" min="0" name="berat_satuan" id="berat_satuan" value="{{ $f('berat_satuan') }}" class="{{ $in }}">
                    </div>
                    <div>
                        <label class="{{ $lb }}">Tanggal Rilis {!! $bintang('tanggal_rilis') !!}</label>
                        <input type="date" name="tanggal_rilis" {{ $req('tanggal_rilis') }} value="{{ $f('tanggal_rilis') ? \Carbon\Carbon::parse($f('tanggal_rilis'))->format('Y-m-d') : '' }}" class="{{ $in }}">
                    </div>
                </div>
            </div>

            {{-- DATA biMBA (LOKAL) --}}
            <div class="rounded-xl border-2 border-emerald-300 bg-emerald-50/50 p-5">
                <div class="font-semibold text-emerald-900 mb-3">Data biMBA-AIUEO (Lokal)</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="{{ $lb }}">Satuan Jual</label>
                        <input type="text" name="satuan_jual" id="satuan_jual" value="{{ $f('satuan_jual') }}" list="opsi-satuan-jual" autocomplete="off" class="{{ $in }}" placeholder="Pilih atau ketik (kosong = otomatis)">
                        <datalist id="opsi-satuan-jual">@foreach($opsi['satuan_jual'] as $v)<option value="{{ $v }}">@endforeach</datalist>
                        <small class="text-gray-500">Kosong = otomatis: Paket bila Isi Jual lebih dari 1, selain itu mengikuti Satuan supplier.</small>
                    </div>
                    <div>
                        <label class="{{ $lb }}">Isi Jual {!! $bintang('isi_jual') !!}</label>
                        <input type="number" min="1" name="isi_jual" id="isi_jual" value="{{ $f('isi_jual') }}" {{ $req('isi_jual') }} class="{{ $in }}">
                        <small class="text-gray-500">Isi per paket yang dijual biMBA (dasar harga paket).</small>
                    </div>
                    <div class="md:col-span-2">
                        <label class="{{ $lb }}">Berat Paket (kg)</label>
                        <input type="text" id="berat_paket_tampil" readonly class="{{ $in }} bg-gray-100">
                        <small class="text-gray-500">Otomatis: Berat Satuan × Isi Jual.</small>
                    </div>
                </div>
            </div>

            {{-- LAINNYA --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="{{ $lb }}">Hal / Lembar / Kertas</label>
                    <div class="flex gap-2">
                        <input type="number" min="1" name="hal" value="{{ $f('hal') }}" placeholder="Hal" class="{{ $in }}">
                        <input type="number" min="1" name="lembar" value="{{ $f('lembar') }}" placeholder="Lembar" class="{{ $in }}">
                        <input type="text" name="kertas" value="{{ $f('kertas') }}" placeholder="Kertas" class="{{ $in }}">
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label class="{{ $lb }}">Ukuran</label>
                    <div class="flex gap-2">
                        <input type="text" name="ukuran" value="{{ $f('ukuran') }}" placeholder="Ukuran (mis. A7)" class="{{ $in }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 flex gap-4">
            <button type="submit" class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-3 rounded-lg font-medium">Simpan</button>
            <a href="{{ !empty($supplier) ? route('supplier-product.index', ['supplier' => $supplier->id]) : route('items.index') }}" class="flex-1 bg-gray-300 hover:bg-gray-400 text-center py-3 rounded-lg font-medium">Batal</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const b = document.getElementById('berat_satuan'), i = document.getElementById('isi_jual'), t = document.getElementById('berat_paket_tampil');
    function hitung() { const x = parseFloat(b.value) || 0, y = parseFloat(i.value) || 0; t.value = (x > 0 && y > 0) ? parseFloat((x * y).toFixed(4)) + ' kg' : ''; }
    const sj = document.getElementById('satuan_jual'), sp = document.querySelector('[name=satuan]');
    const otomatis = v => ['', 'Satuan', 'Paket', (sp ? sp.value.trim() : '')].includes(v.trim());
    let sjManual = !otomatis(sj.value);
    sj.addEventListener('input', () => { sjManual = !otomatis(sj.value); });
    function saran() { if (!sjManual) { const y = parseFloat(i.value) || 0; if (y > 0) sj.value = y > 1 ? 'Paket' : (sp && sp.value.trim() ? sp.value.trim() : 'Satuan'); } }
    if (sp) sp.addEventListener('input', saran);
    b.addEventListener('input', hitung); i.addEventListener('input', () => { hitung(); saran(); }); hitung();
});
</script>
@endsection
