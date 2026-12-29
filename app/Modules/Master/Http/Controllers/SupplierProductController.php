<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Master\Models\Supplier;
use App\Modules\Master\Models\Product;
use Illuminate\Http\Request;

class SupplierProductController extends Controller
{
    /**
     * Tampilkan halaman index (semua supplier beserta produknya)
     */
    public function index()
    {
        $suppliers = Supplier::with('products')->latest()->get();
        $products = Product::orderBy('name')->get();   // sesuaikan dengan nama kolom di tabel products

        $catatan = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('product_supplier', 'catatan')) {
            foreach (\DB::table('product_supplier')->whereNotNull('catatan')->where('catatan', '!=', '')->get(['supplier_id', 'product_id', 'catatan']) as $c) {
                $catatan[$c->supplier_id . '-' . $c->product_id] = $c->catatan;
            }
        }

        // Dari menu samping (Suplier > Produk Supplier > nama supplier): tampilkan satu supplier saja.
        $filterId = (int) request('supplier', 0);
        $daftar = $filterId ? $suppliers->where('id', $filterId)->values() : $suppliers;

        // id Item per produk (untuk tombol Edit produk: koreksi nama/data)
        $itemIds = \App\Modules\Master\Models\Item::whereNotNull('product_id')->pluck('id', 'product_id')->all();

        // Item yang belum disetujui admin (untuk lencana di daftar produk supplier)
        $statusItem = \App\Modules\Master\Models\Item::persetujuanAktif()
            ? \App\Modules\Master\Models\Item::whereNotNull('product_id')->where('persetujuan', '!=', 'disetujui')->pluck('persetujuan', 'product_id')->all()
            : [];

        // Urutan terbaru di atas: pakai id baris pivot (kapan produk ditambahkan ke supplier) bila ada, selain itu id produk
        $urutan = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('product_supplier', 'id')) {
            foreach (\DB::table('product_supplier')->get(['id', 'supplier_id', 'product_id']) as $r) {
                $urutan[$r->supplier_id . '-' . $r->product_id] = $r->id;
            }
        }

        // MOQ per produk per supplier (menu Item > MOQ)
        $moq = [];
        if (\App\Modules\Master\Models\ProductMoq::tersedia()) {
            foreach (\DB::table('product_moq')->get(['supplier_id', 'product_id', 'moq']) as $m) {
                $moq[$m->supplier_id . '-' . $m->product_id] = (int) $m->moq;
            }
        }

        return view('master::supplier_product.index', compact('suppliers', 'products', 'catatan', 'daftar', 'filterId', 'itemIds', 'statusItem', 'urutan', 'moq'));
    }

    /**
     * Simpan relasi supplier - product + harga
     */
    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'product_id'  => 'required|exists:products,id',
            'price'       => 'nullable|numeric|min:0',
        ]);

        $supplier = Supplier::findOrFail($request->supplier_id);

        // Harga khusus supplier: 0/kosong = ikut Harga Beli produk
        $supplier->products()->syncWithoutDetaching([
            $request->product_id => [
                'price' => (float) ($request->price ?? 0)
            ]
        ]);

        return back()->with('success', 'Produk berhasil ditambahkan ke supplier');
    }

    /**
     * Update harga relasi (jika diperlukan)
     */
    public function update(Request $request, $supplierId, $productId)
    {
        $request->validate([
            'price' => 'nullable|numeric|min:0',
        ]);

        $supplier = Supplier::findOrFail($supplierId);

        $supplier->products()->updateExistingPivot($productId, [
            'price' => (float) ($request->price ?? 0)
        ]);

        return redirect()->route('supplier-product.index', ['supplier' => $supplierId])->with('success', 'Harga supplier diperbarui');
    }

    /**
     * Isi relasi supplier - produk otomatis dari data Penerimaan Barang:
     * setiap (supplier, label) yang pernah diterima dihubungkan ke produk Master dengan label itu.
     * Relasi & harga khusus yang sudah ada tidak diubah.
     */
    public function dariPenerimaan()
    {
        $suppliers = Supplier::all();
        $adaCatatan = \Illuminate\Support\Facades\Schema::hasColumn('product_supplier', 'catatan');
        $dp = $suppliers->first(fn ($s) => strtoupper($s->kode_supplier) === 'DP');

        // Kembalikan [supplier, asal]: asal terisi bila nama tidak dikenali dan dimasukkan ke Divisi Pembelian
        $cocok = function (?string $nama) use ($suppliers, $dp) {
            $n = mb_strtolower(trim((string) $nama));
            if ($n === '') return [null, null];
            foreach ($suppliers as $s) {
                if (mb_strtolower(trim($s->nama_supplier)) === $n) return [$s, null];
            }
            $kode = null;
            if (str_contains($n, 'bej')) $kode = 'BEJ';
            elseif (str_contains($n, 'divisi')) $kode = 'DP';
            elseif (str_contains($n, 'mba') || str_contains($n, 'mitra') || str_contains($n, 'menuju')) $kode = 'MBA';
            if ($kode) return [$suppliers->first(fn ($s) => strtoupper($s->kode_supplier) === $kode), null];

            // tidak dikenali (mis. Kantor / Gudang) -> Divisi Pembelian, nama asalnya jadi catatan
            return $dp ? [$dp, trim((string) $nama)] : [null, null];
        };

        $baris = \DB::table('penerimaan_barang')
            ->where(function ($q) { $q->whereNull('batal')->orWhere('batal', false); })
            ->whereNotNull('label')->where('label', '!=', '')
            ->select('supplier', 'label')->distinct()->get();

        $produkPerLabel = Product::whereNotNull('label')->get(['id', 'label'])->groupBy('label');

        $baru = 0; $kePD = 0; $tanpaSupplier = []; $tanpaProduk = []; $catat = [];
        foreach ($baris as $r) {
            [$sup, $asal] = $cocok($r->supplier);
            if (! $sup) { $tanpaSupplier[$r->supplier ?? '(kosong)'] = true; continue; }
            $prods = $produkPerLabel[$r->label] ?? null;
            if (! $prods) { $tanpaProduk[$r->label] = true; continue; }
            foreach ($prods as $p) {
                if ($asal !== null) { $catat[$sup->id . '-' . $p->id][$asal] = true; }
                if (! $sup->products()->where('products.id', $p->id)->exists()) {
                    $sup->products()->attach($p->id, ['price' => 0]);
                    $baru++;
                    if ($asal !== null) $kePD++;
                }
            }
        }

        // simpan catatan asal (digabung dengan catatan yang sudah ada)
        if ($adaCatatan) {
            foreach ($catat as $kunci => $set) {
                [$sid, $pid] = explode('-', $kunci);
                $lama = (string) \DB::table('product_supplier')->where('supplier_id', $sid)->where('product_id', $pid)->value('catatan');
                $gabung = array_filter(array_map('trim', explode(',', $lama)));
                foreach (array_keys($set) as $a) {
                    if (! in_array($a, $gabung, true)) $gabung[] = $a;
                }
                \DB::table('product_supplier')->where('supplier_id', $sid)->where('product_id', $pid)
                    ->update(['catatan' => mb_substr(implode(', ', $gabung), 0, 500)]);
            }
        }

        $pesan = "$baru relasi supplier-produk ditambahkan dari data Penerimaan.";
        if ($catat) {
            $pesan .= $adaCatatan
                ? ' Penerimaan dari kantor/gudang dimasukkan ke Divisi Pembelian dengan catatan asalnya.'
                : ' Penerimaan dari kantor/gudang dimasukkan ke Divisi Pembelian, tetapi catatan asal belum bisa disimpan (jalankan php artisan migrate).';
        }
        if ($tanpaProduk) $pesan .= ' Label belum ada di Master Produk: ' . implode(', ', array_slice(array_keys($tanpaProduk), 0, 40)) . (count($tanpaProduk) > 40 ? ', ...' : '') . '.';
        if ($tanpaSupplier) $pesan .= ' Supplier tidak dikenali: ' . implode(', ', array_keys($tanpaSupplier)) . '.';

        return redirect()->route('supplier-product.index')->with('success', $pesan);
    }

    /**
     * Hapus relasi supplier - product
     */
    public function destroy($supplierId, $productId)
    {
        $supplier = Supplier::findOrFail($supplierId);
        
        $supplier->products()->detach($productId);

        return back()->with('success', 'Relasi produk berhasil dihapus dari supplier');
    }

    /**
     * Optional: Tampilkan form edit harga (jika ingin halaman terpisah)
     */
    public function edit($supplierId, $productId)
    {
        $supplier = Supplier::with('products')->findOrFail($supplierId);
        $product = $supplier->products()->where('product_id', $productId)->firstOrFail();

        return view('master::supplier_product.edit', compact('supplier', 'product'));
    }
}