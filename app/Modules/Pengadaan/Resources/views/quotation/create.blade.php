@extends('layouts.panel')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { z-index: 9999; }
    .select2-container .select2-selection--single { height: 42px; border: 1px solid #d1d5db; border-radius: .375rem; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 40px; padding-left: 12px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; }
    .select2-dropdown { border-radius: .5rem; border: 1px solid #d1d5db; overflow: hidden; }
    .select2-container--default .select2-results__option--highlighted[aria-selected] { background: #162749; }
    .select2-results__options { max-height: 320px; }
</style>
@endpush


@section('title', 'Buat Purchase Request')

@section('content')

<div class="bg-white p-6 rounded-2xl shadow">

    <h2 class="text-xl font-bold mb-4">Buat Purchase Request</h2>

    <form method="POST" action="{{ route('quotation.store') }}">
        @csrf

        <!-- SUPPLIER -->
        <div class="mb-4">
            <label>Supplier</label>
            <select id="supplier" name="supplier_id"
                class="w-full border p-2 rounded" required>
                <option value="">-- Pilih Supplier --</option>
                @foreach($suppliers as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
        </div>

        <!-- NO PR: muncul setelah supplier dipilih, tidak bisa diubah -->
        <div class="mb-4">
            <label>No PR</label>
            <input type="text" id="noPr" value="" readonly tabindex="-1"
                   data-nomor="{{ $nomorBaru }}" placeholder="Pilih supplier dulu"
                   class="w-full border p-2 rounded bg-gray-100 text-gray-700 font-semibold cursor-not-allowed">
        </div>

        <!-- TANGGAL -->
        <div class="mb-4">
            <label>Tanggal</label>
            <input type="date" name="date"
                   class="w-full border p-2 rounded" required>
        </div>

        <!-- ITEMS -->
        <h3 class="font-bold mt-4 mb-2">Items</h3>

        <table class="w-full border" id="items-table">
            <thead>
                <tr class="bg-gray-100">
                    <th>Produk</th>
                    <th width="120">Qty</th>
                    <th width="150">Harga</th>
                    <th width="150">Subtotal</th>
                    <th width="80">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>

        <button type="button" onclick="addRow()"
            class="mt-3 bg-blue-500 text-white px-3 py-1 rounded">
            + Tambah Item
        </button>

        <!-- TOTAL -->
        <div class="mt-6 text-right">
            <h3 class="text-lg font-bold">
                Total: Rp <span id="grand-total">0</span>
            </h3>
        </div>

        <!-- hidden total -->
        <input type="hidden" name="total" id="total-input">
        

        <div class="flex gap-1 mt-4">
            <a href="{{ route('quotation.index') }}"
                class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                ← Back
            </a> 

            <button class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">
                Simpan
            </button>
        </div>

    </form>

</div>

@php
    // Harga per produk per supplier, dihitung di sini (tanpa bergantung pada /get-products):
    // harga khusus supplier kalau > 0, kalau tidak ikut Harga Beli di Master Produk.
    $petaProduk = [];
    foreach ($suppliers as $s) {
        $petaProduk[$s->id] = [];
        foreach ($s->products as $p) {
            $khusus = (float) ($p->pivot->price ?? 0);
            $petaProduk[$s->id][] = [
                'id'    => $p->id,
                'name'  => $p->name,
                'price' => $khusus > 0 ? $khusus : (float) $p->harga_beli,
            ];
        }
    }
@endphp
<script>
// pilihan supplier yang diingat browser saat kembali ke halaman ini
window.addEventListener('pageshow', function () { var el = document.getElementById('supplier'); if (el.value) el.dispatchEvent(new Event('change')); });
const petaProduk = @json($petaProduk);
let products = [];

// =========================
// LOAD PRODUK BY SUPPLIER
// =========================
document.getElementById('supplier').addEventListener('change', function () {

    let supplierId = this.value;
    const noPr = document.getElementById('noPr');
    noPr.value = supplierId ? noPr.dataset.nomor : '';

    if (!supplierId) {
        products = [];
        document.querySelector('#items-table tbody').innerHTML = '';
        updateGrandTotal();
        return;
    }

    products = (petaProduk[supplierId] || []).map(p => ({
        id: p.id,
        name: p.name,
        price: Number(p.price) || 0
    }));

    document.querySelector('#items-table tbody').innerHTML = '';
    updateGrandTotal();
});


// =========================
// TAMBAH ROW
// =========================
function addRow() {

    if (products.length === 0) {
        alert('Pilih supplier dulu!');
        return;
    }

    let index = Date.now();

    let options = '<option></option>' + products.map(p => `
        <option value="${p.id}" data-price="${p.price}">
            ${p.name}
        </option>
    `).join('');

    let row = `
    <tr>
        <td>
            <select name="items[${index}][product_id]" class="product border p-2 w-full">
                ${options}
            </select>
        </td>
        <td>
            <input type="number" name="items[${index}][qty]" class="qty border p-2 w-full" value="1">
        </td>
        <td>
            <input type="number" name="items[${index}][price]" class="price border p-2 w-full" readonly>
        </td>
        <td>
            <input type="number" class="subtotal border p-2 w-full" readonly>
        </td>
        <td>
            <button type="button" onclick="removeRow(this)">❌</button>
        </td>
    </tr>
    `;

    document.querySelector('#items-table tbody').insertAdjacentHTML('beforeend', row);

    let lastRow = document.querySelector('#items-table tbody tr:last-child');

    setPrice(lastRow);
    calculateRow(lastRow);

    // dropdown produk bisa dicari (Select2)
    if (window.jQuery && jQuery.fn.select2) {
        let $sel = jQuery(lastRow.querySelector('.product'));
        $sel.select2({ placeholder: 'Cari produk...', width: '100%', dropdownParent: jQuery(document.body) })
            .on('select2:select', function () {
                setPrice(lastRow);
                calculateRow(lastRow);
                
            });
        $sel.select2('open');
    }
}


// =========================
// HAPUS ROW
// =========================
function removeRow(btn) {
    btn.closest('tr').remove();
    updateGrandTotal();
}


// =========================
// EVENT LISTENER
// =========================
document.addEventListener('change', function(e) {

    let row = e.target.closest('tr');
    if (!row) return;

    if (e.target.classList.contains('product')) {
        setPrice(row);
        calculateRow(row);
    }

    if (e.target.classList.contains('qty')) {
        calculateRow(row);
    }
});


// =========================
// SET PRICE
// =========================
function setPrice(row) {

    let select = row.querySelector('.product');
    let selectedOption = select.options[select.selectedIndex];

    let price = selectedOption.dataset.price;

    if (!price || price === 'undefined') {
        price = 0;
    }

    row.querySelector('.price').value = price;
}


// =========================
// HITUNG SUBTOTAL
// =========================
function calculateRow(row) {

    let qty = parseFloat(row.querySelector('.qty').value) || 0;
    let price = parseFloat(row.querySelector('.price').value) || 0;

    let subtotal = qty * price;

    row.querySelector('.subtotal').value = subtotal;

    updateGrandTotal();
}


// =========================
// GRAND TOTAL
// =========================
function updateGrandTotal() {

    let total = 0;

    document.querySelectorAll('.subtotal').forEach(el => {
        total += parseFloat(el.value) || 0;
    });

    document.getElementById('grand-total').innerText = total.toLocaleString();

    // kirim ke backend
    document.getElementById('total-input').value = total;
}
</script>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
// Kolom pencarian langsung aktif saat dropdown dibuka
jQuery(document).on('select2:open', function () {
    var f = document.querySelector('.select2-container--open .select2-search__field');
    if (f) { f.focus(); }
});
</script>
@endpush
