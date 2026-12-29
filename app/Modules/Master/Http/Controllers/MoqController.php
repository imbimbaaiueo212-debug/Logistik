<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Master\Exports\MoqExport;
use App\Modules\Master\Imports\MoqImport;
use App\Modules\Master\Models\ProductMoq;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/** Import / export MOQ (Minimum Order Quantity dari supplier, per produk per supplier). Tampil dan diedit di Data Item. */
class MoqController extends Controller
{
    private function query(Request $request)
    {
        $q = ProductMoq::query()
            ->join('products as p', 'p.id', '=', 'product_moq.product_id')
            ->join('suppliers as s', 's.id', '=', 'product_moq.supplier_id')
            ->select('product_moq.*', 'p.label as p_label', 'p.name as p_name', 'p.satuan as p_satuan', 'p.hal as p_hal', (\App\Modules\Master\Models\Item::ukuranAktif() ? "p.ukuran as p_ukuran" : "p.satuan as p_ukuran"),  's.kode_supplier as s_kode', 's.nama_supplier as s_nama');
        if ($request->filled('supplier')) {
            $q->where('product_moq.supplier_id', (int) $request->input('supplier'));
        }
        if (($cari = trim((string) $request->input('cari', ''))) !== '') {
            $q->where(function ($x) use ($cari) {
                $x->where('p.label', 'like', "%$cari%")->orWhere('p.name', 'like', "%$cari%")->orWhere('p.sku', 'like', "%$cari%");
            });
        }

        return $q->orderBy('s.nama_supplier')->orderBy('p.label');
    }

    public function import(Request $request)
    {
        if (! ProductMoq::tersedia() || ! \App\Modules\Master\Models\ItemUpdateUsulan::tersedia()) {
            return back()->with('error', 'Tabel MOQ / usulan Update Item belum ada. Jalankan SQL 43 dan SQL 45 di phpMyAdmin.');
        }
        $request->validate([
            'file'          => 'required|file|mimes:xlsx,xls,csv,pdf|max:20480',
            'supplier_id'   => 'nullable|integer|exists:suppliers,id',
            'tanggal_rilis' => 'required|date',
            'bukti'         => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'tanggal_rilis.required' => 'Tanggal rilis wajib diisi.',
            'bukti.mimes'            => 'Bukti harus berupa PDF, JPG, atau PNG.',
            'bukti.max'              => 'Ukuran bukti maksimal 5 MB.',
        ]);
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $imp = new MoqImport();
        $imp->tanggalRilis = \Illuminate\Support\Carbon::parse($request->input('tanggal_rilis'))->toDateString();
        // bukti: file khusus bila diupload, selain itu file import itu sendiri dipakai sebagai bukti
        $fb = $request->file('bukti') ?: $request->file('file');
        $imp->buktiPath = $fb->store('bukti-update-item');
        $imp->buktiNama = mb_substr($fb->getClientOriginalName(), 0, 250);
        try {
            $imp->jalankan($request->file('file'), $request->filled('supplier_id') ? (int) $request->input('supplier_id') : null);
        } catch (\Throwable $e) {
            return back()->with('error', 'Import gagal: ' . $e->getMessage());
        }

        $pesan = "Import selesai: {$imp->dibuat} usulan baru, {$imp->diperbarui} usulan diperbarui, {$imp->tidakBerubah} tidak berubah, {$imp->dilewati} dilewati. Usulan menunggu ACC di menu Update Item.";
        if ($imp->belumTerhubung) {
            $pesan .= " {$imp->belumTerhubung} produk belum terdaftar di Produk Supplier untuk supplier itu (MOQ tetap bisa disetujui).";
        }
        if ($imp->catatan) {
            $pesan .= ' ' . e(implode('; ', $imp->catatan));
        }

        return redirect()->route('items.perbarui')->with($imp->dibuat + $imp->diperbarui + $imp->tidakBerubah > 0 ? 'success' : 'error', $pesan);
    }

    public function export(Request $request)
    {
        $baris = ProductMoq::tersedia()
            ? $this->query($request)->get()->map(fn ($r) => [$r->s_kode, $r->p_label, $r->p_name, $r->moq, \App\Modules\Master\Models\Item::ukuranAktif() ? $r->p_ukuran : '', $r->p_hal, $r->catatan])
            : collect();

        return Excel::download(new MoqExport($baris), 'moq.xlsx');
    }

    /** Template import: kolom sama dengan yang dibaca import, dengan satu baris contoh. */
    public function template()
    {
        return Excel::download(new MoqExport(collect([['MBA', 'PCA7K1A', 'Pic. Cards A7 Level K-1A', 500, 'A7', 48, 'contoh: hapus baris ini']])), 'template-moq.xlsx');
    }
}
