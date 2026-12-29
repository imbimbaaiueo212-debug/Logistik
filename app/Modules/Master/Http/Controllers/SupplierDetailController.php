<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Detail Supplier (nama, SKU/kode, email, phone, dst.) dalam tampilan baru.
 * Kolom dibaca dari tabel "suppliers" apa adanya, jadi tidak bergantung pada nama kolom tertentu.
 */
class SupplierDetailController extends Controller
{
    /** Kolom yang boleh diisi/diubah lewat form (semua kolom kecuali id & stempel waktu). */
    private function kolom(): array
    {
        return array_values(array_diff(
            Schema::getColumnListing('suppliers'),
            ['id', 'created_at', 'updated_at', 'deleted_at']
        ));
    }

    private function aturan(array $kolom): array
    {
        $r = [];
        foreach ($kolom as $k) {
            $r[$k] = ['nullable', 'string', 'max:255'];
        }
        if (isset($r['nama_supplier'])) {
            $r['nama_supplier'] = ['required', 'string', 'max:255'];
        }
        if (isset($r['email'])) {
            $r['email'] = ['nullable', 'email', 'max:255'];
        }

        return $r;
    }

    public function index()
    {
        $kolom = $this->kolom();
        $urut = in_array('nama_supplier', $kolom, true) ? 'nama_supplier' : 'id';
        $suppliers = DB::table('suppliers')->orderBy($urut)->get();

        return view('master::supplier_detail.index', compact('suppliers', 'kolom'));
    }

    public function store(Request $request)
    {
        $kolom = $this->kolom();
        $data = $request->validate($this->aturan($kolom));
        $data = array_intersect_key($data, array_flip($kolom));
        foreach ($kolom as $k) {
            if (! array_key_exists($k, $data)) {
                $data[$k] = null;
            }
        }
        if (Schema::hasColumn('suppliers', 'created_at')) {
            $data['created_at'] = now();
            $data['updated_at'] = now();
        }

        try {
            DB::table('suppliers')->insert($data);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan supplier: ' . $e->getMessage());
        }

        return redirect()->route('supplier-detail.index')->with('success', 'Supplier berhasil ditambahkan');
    }

    public function update(Request $request, $id)
    {
        $kolom = $this->kolom();
        $data = $request->validate($this->aturan($kolom));
        $data = array_intersect_key($data, array_flip($kolom));
        if (Schema::hasColumn('suppliers', 'updated_at')) {
            $data['updated_at'] = now();
        }

        try {
            DB::table('suppliers')->where('id', $id)->update($data);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengubah supplier: ' . $e->getMessage());
        }

        return redirect()->route('supplier-detail.index')->with('success', 'Supplier berhasil diubah');
    }

    public function destroy($id)
    {
        try {
            DB::table('suppliers')->where('id', $id)->delete();
        } catch (\Throwable $e) {
            return back()->with('error', 'Supplier tidak bisa dihapus karena sudah dipakai di data lain (produk supplier, Purchase Request, atau PO).');
        }

        return redirect()->route('supplier-detail.index')->with('success', 'Supplier berhasil dihapus');
    }
}
