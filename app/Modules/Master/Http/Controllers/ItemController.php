<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Exports\ItemsExport;
use App\Modules\Master\Imports\ItemsImport;
use App\Modules\Master\Models\Category;
use App\Modules\Master\Models\Item;
use App\Modules\Master\Models\Product;
use App\Modules\Master\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/** Menu Item: data produk TANPA harga (bisa dibuat, diedit, dihapus). Harga hanya lewat Penyesuaian Harga. */
class ItemController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->get('per_page', 20), [20, 50, 100, 250, 500], true) ? (int) $request->get('per_page', 20) : 20;

        $q = Item::query()->with('produk:id,harga_beli');
        foreach (['jenis', 'kategori', 'sub_kategori'] as $k) {
            if ($request->filled($k)) { $q->where($k, $request->input($k)); }
        }
        if ($request->filled('cari')) {
            $c = '%' . $request->cari . '%';
            $q->where(fn ($w) => $w->where('label', 'like', $c)->orWhere('name', 'like', $c)->orWhere('sku', 'like', $c));
        }

        $items = $q->orderBy('id', 'desc')->paginate($perPage)->withQueryString();
        $pilihan = fn (string $kol) => Item::whereNotNull($kol)->where($kol, '!=', '')->distinct()->orderBy($kol)->pluck($kol);

        return view('master::items.index', [
            'items' => $items, 'perPage' => $perPage,
            'jenisList' => $pilihan('jenis'), 'kategoriList' => $pilihan('kategori'), 'subKategoriList' => $pilihan('sub_kategori'),
        ]);
    }

    public function create(Request $request)
    {
        // ?supplier=ID : produk baru dibuat dari halaman supplier (supplier terkunci + usulan harga beli)
        $supplier = $request->filled('supplier') ? Supplier::find($request->input('supplier')) : null;

        return view('master::items.form', ['item' => new Item(), 'opsi' => $this->opsi(), 'supplier' => $supplier]);
    }

    public function store(Request $request)
    {
        $supplier = $request->filled('supplier_id') ? Supplier::findOrFail($request->input('supplier_id')) : null;
        $item = DB::transaction(function () use ($request, $supplier) {
            $item = Item::create($this->data($request, null));
            // produk baru belum tampil di Master Produk (Rekap) sampai di-ACC Jual di Penyesuaian Harga
            if ($item->product_id && \Illuminate\Support\Facades\Schema::hasColumn('products', 'belum_acc')) {
                DB::table('products')->where('id', $item->product_id)->update(['belum_acc' => 1]);
            }
            if ($supplier) {
                $this->daftarkanKeSupplier($item, $supplier);
            }

            return $item;
        });

        if ($supplier) {
            return redirect()->route('supplier-product.index', ['supplier' => $supplier->id])
                ->with('success', 'Produk <b>' . e($item->name) . '</b> dibuat dan didaftarkan ke ' . e($supplier->nama_supplier)
                    . '. Produk belum punya harga: ajukan harga lewat Penyesuaian Harga (Beli lalu Jual); setelah di-ACC harganya muncul di sini dan di Master Produk.');
        }

        // harga tidak diisi di Item: arahkan ke Penyesuaian Harga Beli lewat banner di daftar Item
        return redirect()->route('items.index')
            ->with('success', 'Item berhasil ditambahkan.')
            ->with('item_baru', $item->label);
    }

    public function edit(Request $request, Item $item)
    {
        // ?supplier=ID : dibuka dari halaman supplier (supplier terkunci, Batal/simpan kembali ke halaman supplier)
        $supplier = $request->filled('supplier') ? Supplier::find($request->input('supplier')) : null;

        return view('master::items.form', ['item' => $item, 'opsi' => $this->opsi(), 'supplier' => $supplier]);
    }

    public function update(Request $request, Item $item)
    {
        $item->update($this->data($request, $item));

        if ($request->filled('supplier_id')) {
            return redirect()->route('supplier-product.index', ['supplier' => (int) $request->input('supplier_id')])
                ->with('success', 'Produk <b>' . e($item->name) . '</b> berhasil diperbarui.');
        }

        return redirect()->route('items.index')->with('success', 'Item berhasil diperbarui.');
    }

    public function destroy(Item $item)
    {
        $item->delete();

        return redirect()->route('items.index')->with('success', 'Item dihapus. Produknya hilang dari Master Produk (Rekap), riwayat harga dan order tetap tersimpan.');
    }

    public function export()
    {
        return Excel::download(new ItemsExport, 'item.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:20480']);
        @set_time_limit(300);
        @ini_set('memory_limit', '768M');

        $imp = new ItemsImport();
        try {
            $imp->jalankan($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Import gagal: ' . $e->getMessage());
        }

        $pesan = "Import selesai: {$imp->dibuat} item baru, {$imp->diperbarui} diperbarui, {$imp->dilewati} dilewati.";
        if ($imp->catatan) { $pesan .= ' ' . implode('; ', $imp->catatan); }

        return back()->with('success', $pesan);
    }

    /** Produk baru dari halaman supplier: hanya didaftarkan ke supplier, TANPA harga (harga masuk lewat Penyesuaian Harga). */
    private function daftarkanKeSupplier(Item $item, Supplier $supplier): void
    {
        $produk = Product::findOrFail($item->product_id);

        // relasi supplier - produk (harga khusus 0 = ikut Harga Beli produk dari Penyesuaian Harga)
        $supplier->products()->syncWithoutDetaching([$produk->id => ['price' => 0]]);
    }

    /** Kolom wajib. Item baru: wajib diisi. Item lama: wajib hanya bila nilainya sebelumnya sudah ada (data lama yang kosong tetap bisa disimpan). */
    private function wajib(?Item $item, string $kolom): string
    {
        return (! $item || filled($item->{$kolom})) ? 'required' : 'nullable';
    }

    /** Pilihan dropdown (Jenis, Kategori, Sub Kategori, Satuan) diambil dari Rekap; tetap bisa diketik manual. */
    private function opsi(): array
    {
        $hasil = [];
        foreach (['jenis', 'kategori', 'sub_kategori', 'satuan'] as $k) {
            $hasil[$k] = Product::rekap()->whereNotNull($k)->where($k, '!=', '')->distinct()->orderBy($k)->pluck($k);
        }

        $hasil['role'] = Product::rekap()->whereNotNull('role')->where('role', '!=', '')->distinct()->pluck('role')
            ->merge(['jual', 'tidak_dijual', 'stock'])->unique()->sort()->values();
        // Satuan Jual: semua satuan yang ada di Rekap (supplier maupun jual) + Satuan & Paket
        $hasil['satuan_jual'] = Product::rekap()->whereNotNull('satuan_jual')->where('satuan_jual', '!=', '')->distinct()->pluck('satuan_jual')
            ->merge($hasil['satuan'])->merge(['Satuan', 'Paket'])
            ->unique(fn ($v) => mb_strtolower(trim($v)))->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        return $hasil;
    }

    /** Validasi + olah data form (harga sengaja tidak ada di sini). */
    private function data(Request $request, ?Item $item): array
    {
        $d = $request->validate([
            'name'          => 'required|string|max:255',
            // keunikan hanya diperiksa bila label BARU/diganti (label lama yang kebetulan duplikat tetap bisa disimpan)
            'label'         => array_filter([$item ? 'nullable' : 'required', 'string', 'max:100',
                ($item && strcasecmp(trim((string) $request->input('label')), trim((string) $item->label)) === 0) ? null : Rule::unique('items', 'label')->ignore($item?->id)]),
            'sku'           => [$this->wajib($item, 'sku'), 'string', 'max:100'],
            'jenis'         => [$this->wajib($item, 'jenis'), 'string', 'max:255'],
            'kategori'      => [$this->wajib($item, 'kategori'), 'string', 'max:255'],
            'sub_kategori'  => [$this->wajib($item, 'sub_kategori'), 'string', 'max:255'],
            'satuan'        => [$this->wajib($item, 'satuan'), 'string', 'max:100'],
            'berat_satuan'  => 'nullable|numeric|min:0',
            'isi'           => [$this->wajib($item, 'isi'), 'integer', 'min:1'],
            'satuan_jual'   => 'nullable|string|max:100',
            'isi_jual'      => [$this->wajib($item, 'isi_jual'), 'integer', 'min:1'],
            'status'        => 'nullable|string|max:100',
            'tanggal_rilis' => [$this->wajib($item, 'tanggal_rilis'), 'date'],
            'hal'           => 'nullable|integer|min:1',
            'lembar'        => 'nullable|integer|min:1',
            'kertas'        => 'nullable|string|max:100',
        ]);

        $d['kategori_id'] = filled($d['kategori'] ?? null) ? Category::where('nama', $d['kategori'])->value('id') : null;
        $isiPaket = $d['isi_jual'] ?? $d['isi'] ?? null;
        if (blank($d['satuan_jual'] ?? null)) {
            $d['satuan_jual'] = ((int) $isiPaket) > 1 ? 'Paket' : (filled($d['satuan'] ?? null) ? $d['satuan'] : 'Satuan'); // kosong = otomatis (Isi 1 mengikuti satuan supplier)
        }
        $d['berat_paket'] = (! empty($d['berat_satuan']) && ! empty($isiPaket)) ? round($d['berat_satuan'] * $isiPaket, 4) : null;
        return $d;
    }
}
