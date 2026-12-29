@php
    // $idx = indeks blok (angka, atau __IDX__ untuk templat), $no = nomor tampil
    $v = fn ($f) => old("items.$idx.$f");
    $in = 'w-full border border-gray-300 rounded-lg px-4 py-2.5';
    $lb = 'block text-sm font-medium mb-1';
    $nm = fn ($f) => "items[$idx][$f]";
@endphp
<div class="blok-item rounded-2xl border-2 border-gray-200 p-5 space-y-5 bg-white" data-idx="{{ $idx }}">
    <div class="flex items-center justify-between">
        <div class="font-semibold text-lg">Item ke-<span class="blok-no">{{ $no ?? 1 }}</span></div>
        <button type="button" class="blok-hapus text-sm text-red-600 hover:underline" @if(($no ?? 1) == 1) style="display:none" @endif>Hapus item ini</button>
    </div>

    {{-- SUPPLIER + HARGA BELI --}}
    <div class="rounded-xl border-2 border-amber-300 bg-amber-50/60 p-5 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label class="{{ $lb }}">Supplier @if(empty($supplier))<span class="text-gray-400 font-normal">(boleh kosong)</span>@endif</label>
            @if(!empty($supplier))
                <input type="hidden" name="{{ $nm('supplier_id') }}" value="{{ $supplier->id }}">
                <div class="w-full border border-gray-200 bg-gray-100 rounded-lg px-4 py-2.5">{{ $supplier->kode_supplier }} - {{ $supplier->nama_supplier }}</div>
            @else
                <select name="{{ $nm('supplier_id') }}" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 bg-white">
                    <option value="">- Tanpa supplier -</option>
                    @foreach(($daftarSupplier ?? []) as $s)
                        <option value="{{ $s->id }}" @selected((string) $v('supplier_id') === (string) $s->id)>{{ $s->kode_supplier }} - {{ $s->nama_supplier }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <div>
            <label class="{{ $lb }}">Harga Beli (Rp per satuan supplier)</label>
            <input type="number" min="0" step="any" name="{{ $nm('harga_supplier') }}" value="{{ $v('harga_supplier') }}" placeholder="0" class="w-full border border-gray-300 rounded-lg px-4 py-2.5">
            <small class="text-gray-600">Harga Jual dihitung otomatis saat admin menyetujui.</small>
        </div>
        @if(\App\Modules\Master\Models\Item::wadahAktif())
        <div>
            <label class="{{ $lb }}">Harga di bukti (Rp)</label>
            <input type="number" min="0" step="any" name="{{ $nm('harga_bukti') }}" value="{{ $v('harga_bukti') }}" placeholder="Sama dengan Harga Beli" class="w-full border border-gray-300 rounded-lg px-4 py-2.5">
            <small class="text-gray-600">Ketik harga persis seperti di file bukti. Admin diberi peringatan bila beda dari Harga Beli.</small>
        </div>
        @endif
    </div>

    @include('master::items._rumus_jual', ['nmPengali' => $nm('pengali_jual'), 'nmBulat' => $nm('pembulatan_jual'), 'pengali' => $v('pengali_jual'), 'bulat' => $v('pembulatan_jual')])

    {{-- DATA PRODUK --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <label class="{{ $lb }}">Nama Produk <span class="text-red-500">*</span></label>
            <input type="text" name="{{ $nm('name') }}" value="{{ $v('name') }}" required class="{{ $in }}">
        </div>
        <div>
            <label class="{{ $lb }}">Label <span class="text-red-500">*</span></label>
            <input type="text" name="{{ $nm('label') }}" value="{{ $v('label') }}" required class="{{ $in }}">
            <small class="text-gray-500">Kunci unik produk (dipakai Import dan Quotation).</small>
        </div>
        <div>
            <label class="{{ $lb }}">SKU <span class="text-red-500">*</span></label>
            <input type="text" name="{{ $nm('sku') }}" value="{{ $v('sku') }}" required class="{{ $in }}">
        </div>
        <div>
            <label class="{{ $lb }}">Jenis <span class="text-red-500">*</span></label>
            <input type="text" name="{{ $nm('jenis') }}" value="{{ $v('jenis') }}" list="opsi-jenis" autocomplete="off" required class="{{ $in }}" placeholder="Pilih atau ketik">
        </div>
        <div>
            <label class="{{ $lb }}">Kategori <span class="text-red-500">*</span></label>
            <input type="text" name="{{ $nm('kategori') }}" value="{{ $v('kategori') }}" list="opsi-kategori" autocomplete="off" required class="{{ $in }}" placeholder="Pilih atau ketik">
        </div>
        <div class="md:col-span-2">
            <label class="{{ $lb }}">Sub Kategori <span class="text-red-500">*</span></label>
            <input type="text" name="{{ $nm('sub_kategori') }}" value="{{ $v('sub_kategori') }}" list="opsi-sub" autocomplete="off" required class="{{ $in }}" placeholder="Pilih atau ketik">
        </div>
    </div>

    {{-- DATA SUPPLIER --}}
    <div class="rounded-xl border-2 border-sky-300 bg-sky-50/50 p-5">
        <div class="font-semibold text-sky-900 mb-3">Data Supplier</div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="{{ $lb }}">Satuan <span class="text-red-500">*</span></label>
                <input type="text" name="{{ $nm('satuan') }}" value="{{ $v('satuan') }}" list="opsi-satuan" autocomplete="off" required class="{{ $in }} f-satuan" placeholder="Pilih atau ketik">
            </div>
            <div>
                <label class="{{ $lb }}">Isi <span class="text-red-500">*</span></label>
                <input type="number" min="1" name="{{ $nm('isi') }}" value="{{ $v('isi') }}" required class="{{ $in }}">
            </div>
            <div>
                <label class="{{ $lb }}">Berat Satuan (kg)</label>
                <input type="number" step="any" min="0" name="{{ $nm('berat_satuan') }}" value="{{ $v('berat_satuan') }}" class="{{ $in }} f-berat">
            </div>
            <div>
                <label class="{{ $lb }}">Tanggal Rilis <span class="text-red-500">*</span></label>
                <input type="date" name="{{ $nm('tanggal_rilis') }}" value="{{ $v('tanggal_rilis') }}" required class="{{ $in }} f-tgl">
            </div>
        </div>
    </div>

    {{-- DATA biMBA (LOKAL) --}}
    <div class="rounded-xl border-2 border-emerald-300 bg-emerald-50/50 p-5">
        <div class="font-semibold text-emerald-900 mb-3">Data biMBA-AIUEO (Lokal)</div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="{{ $lb }}">Satuan Jual</label>
                <input type="text" name="{{ $nm('satuan_jual') }}" value="{{ $v('satuan_jual') }}" list="opsi-satuan-jual" autocomplete="off" class="{{ $in }} f-satuan-jual" placeholder="Pilih atau ketik (kosong = otomatis)">
                <small class="text-gray-500">Kosong = otomatis: Paket bila Isi Jual lebih dari 1, selain itu mengikuti Satuan supplier.</small>
            </div>
            <div>
                <label class="{{ $lb }}">Isi Jual <span class="text-red-500">*</span></label>
                <input type="number" min="1" name="{{ $nm('isi_jual') }}" value="{{ $v('isi_jual') }}" required class="{{ $in }} f-isi-jual">
                <small class="text-gray-500">Isi per paket yang dijual biMBA (dasar harga paket).</small>
            </div>
            <div class="md:col-span-2">
                <label class="{{ $lb }}">Berat Paket (kg)</label>
                <input type="text" readonly class="{{ $in }} bg-gray-100 f-berat-paket">
                <small class="text-gray-500">Otomatis: Berat Satuan × Isi Jual.</small>
            </div>
        </div>
    </div>

    {{-- LAINNYA --}}
    <div>
        <label class="{{ $lb }}">Hal / Lembar / Kertas</label>
        <div class="flex gap-2">
            <input type="number" min="1" name="{{ $nm('hal') }}" value="{{ $v('hal') }}" placeholder="Hal" class="{{ $in }}">
            <input type="number" min="1" name="{{ $nm('lembar') }}" value="{{ $v('lembar') }}" placeholder="Lembar" class="{{ $in }}">
            <input type="text" name="{{ $nm('kertas') }}" value="{{ $v('kertas') }}" placeholder="Kertas" class="{{ $in }}">
        </div>
    </div>

    <div>
        <label class="{{ $lb }}">Ukuran</label>
        <div class="flex gap-2">
            <input type="text" name="{{ $nm('ukuran') }}" value="{{ $v('ukuran') }}" placeholder="Ukuran (mis. A7)" class="{{ $in }}">
        </div>
    </div>
</div>
