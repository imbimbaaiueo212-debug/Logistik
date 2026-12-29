<?php

namespace App\Modules\Pengadaan\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Master\Models\Supplier;
use App\Modules\Master\Models\Product;
use App\Modules\Pengadaan\Models\PurchaseOrder;
use App\Modules\Pengadaan\Models\PurchaseOrderItem;
use App\Modules\Pengadaan\Services\PoSelisih;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Modules\Pengadaan\Services\DokumenCetak;

class PurchaseOrderController extends Controller
{
    /** PO yang sudah punya penerimaan / kelebihan / tutup kurang tidak boleh diedit atau dihapus. */
    private function tolakJikaTerkunci(PurchaseOrder $po)
    {
        if (PoSelisih::terkunci($po->id)) {
            return redirect()->route('po.show', $po->id)
                ->with('error', 'PO ini sudah punya penerimaan atau kelebihan, jadi tidak bisa diedit atau dihapus. Gunakan Detail PO untuk penerimaan susulan.');
        }

        return null;
    }

    public function index()
    {
        $pos = PurchaseOrder::with('supplier')->latest()->get();
        $terkunci = PoSelisih::terkunciIds($pos->pluck('id')->all());
        return view('pengadaan::po.index', compact('pos', 'terkunci'));
    }

    public function create()
    {
        $suppliers = Supplier::all();
        return view('pengadaan::po.create', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'products'    => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.qty'        => 'required|integer|min:1',
            'products.*.price'      => 'required|integer|min:0',
        ]);

        $po = PurchaseOrder::create([
            'supplier_id' => $request->supplier_id,
            'date'        => now(),
            'total'       => 0,
        ]);

        $total = 0;

        foreach ($request->products as $p) {
            $subtotal = $p['qty'] * $p['price'];

            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id'        => $p['product_id'],
                'qty'               => $p['qty'],
                'price'             => $p['price'],
                'subtotal'          => $subtotal,
            ]);

            $total += $subtotal;
        }

        $po->update(['total' => $total]);

        return redirect()->route('po.index')
                         ->with('success', 'Purchase Order berhasil dibuat');
    }

    // ================== EDIT ==================
    public function edit(PurchaseOrder $po)
{
    if ($tolak = $this->tolakJikaTerkunci($po)) {
        return $tolak;
    }

    $suppliers = Supplier::all();
    // eager load items + product
    $po->load('items.product');   // atau sesuai relasi kamu

    return view('pengadaan::po.edit', compact('po', 'suppliers'));
}

    public function update(Request $request, PurchaseOrder $po)
    {
        if ($tolak = $this->tolakJikaTerkunci($po)) {
            return $tolak;
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'products'    => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.qty'        => 'required|integer|min:1',
            'products.*.price'      => 'required|integer|min:0',
        ]);

        // Update header PO
        $po->update([
            'supplier_id' => $request->supplier_id,
            'date'        => now(),
        ]);

        // Hapus semua item lama
        $po->items()->delete();

        // Insert item baru
        $total = 0;
        foreach ($request->products as $p) {
            $subtotal = $p['qty'] * $p['price'];

            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id'        => $p['product_id'],
                'qty'               => $p['qty'],
                'price'             => $p['price'],
                'subtotal'          => $subtotal,
            ]);

            $total += $subtotal;
        }

        $po->update(['total' => $total]);

        return redirect()->route('po.index')
                         ->with('success', 'Purchase Order berhasil diupdate');
    }

    // ================== DELETE ==================
    public function destroy(PurchaseOrder $po)
    {
        if ($tolak = $this->tolakJikaTerkunci($po)) {
            return $tolak;
        }

        // Karena migration sudah pakai cascadeOnDelete, items otomatis terhapus
        $po->delete();

        return redirect()->route('po.index')
                         ->with('success', 'Purchase Order berhasil dihapus');
    }

    public function show($id)
{
    $po = PurchaseOrder::with(['supplier', 'items.product'])->findOrFail($id);

    return view('pengadaan::po.show', compact('po'));
}

    /** Data cetak PO. Tanda tangan ikut kalau PO berasal dari quotation yang sudah disetujui. */
    private function dataCetak($id): array
    {
        $po = PurchaseOrder::with(['supplier', 'items.product'])->findOrFail($id);

        $baris = [];
        foreach ($po->items as $i => $it) {
            $harga = (float) $it->price;
            $baris[] = [
                'no'       => $i + 1,
                'produk'   => optional($it->product)->name ?? '-',
                'label'    => optional($it->product)->label ?? '',
                'satuan'   => optional($it->product)->satuan ?? '',
                'qty'      => (float) $it->qty,
                'harga'    => $harga,
                'subtotal' => (float) ($it->subtotal ?? ($it->qty * $harga)),
            ];
        }

        $d = [
            'id'       => $po->id,
            'judul'    => 'PURCHASE ORDER',
            'nomor'    => 'PO.' . $po->id,
            'periode'  => \Carbon\Carbon::parse($po->date)->format('Y'),
            'tanggal'  => \Carbon\Carbon::parse($po->date)->format('d/m/Y'),
            'tanggalPanjang' => DokumenCetak::tanggalPanjang($po->date),
            'supplier' => $po->supplier->nama_supplier ?? $po->supplier->name ?? '-',
            'kepada'   => $po->supplier->nama_supplier ?? $po->supplier->name ?? '-',
            'dari'     => 'Logistik biMBA AIUEO',
            'baris'    => $baris,
            'total'    => (float) $po->total,
        ];

        $quotationId = $po->quotation_id ?? null;
        $q = $quotationId ? DB::table('quotations')->where('id', $quotationId)->first() : null;
        if ($q) {
            $d['rujukan'] = preg_replace('/^QT-/', 'PR-', (string) ($q->number ?? ('PR-' . $q->id)));
            if (in_array($q->status ?? '', ['approved', 'created PO'], true)) {
                $oleh = $q->disetujui_oleh ?? null;
                $waktu = ! empty($q->disetujui_pada) ? \Carbon\Carbon::parse($q->disetujui_pada)->format('d/m/Y H:i') : '';
                $d = DokumenCetak::denganTtd($d, $oleh ?: '-', $waktu);
            }
        }

        return $d;
    }

    /** PDF PO (dibuka di tab baru untuk dicetak). */
    public function pdf($id)
    {
        $d = $this->dataCetak($id);

        return response(DokumenCetak::pdf($d), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="PO-' . $d['id'] . '.pdf"',
        ]);
    }

    /** Excel PO. */
    public function excel($id)
    {
        $d = $this->dataCetak($id);

        return response(DokumenCetak::excel($d), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="PO-' . $d['id'] . '.xlsx"',
        ]);
    }

}
