<?php

namespace App\Modules\Pengadaan\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Master\Models\Supplier;
use App\Modules\Master\Models\Product;
use App\Modules\Pengadaan\Models\PurchaseOrder;
use App\Modules\Pengadaan\Models\PurchaseOrderItem;
use App\Modules\Pengadaan\Models\Quotation;
use App\Modules\Pengadaan\Services\PoSelisih;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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
        $prSiap = Schema::hasColumn('quotations', 'token') && Schema::hasColumn('purchase_orders', 'quotation_id')
            ? Quotation::siapJadiPo()->with('suppliers.supplier')->latest('id')->get()
            : collect();

        return view('pengadaan::po.index', compact('pos', 'terkunci', 'prSiap'));
    }

    public function create()
    {
        $suppliers = Supplier::all();
        return view('pengadaan::po.create', compact('suppliers'));
    }

    /** Cari PR yang siap dijadikan PO dan cocokkan tokennya. */
    private function prDenganToken($id, ?string $token, bool $kunci = false): ?Quotation
    {
        $q = Quotation::siapJadiPo()->whereKey($id);
        if ($kunci) {
            $q->lockForUpdate();
        }
        $pr = $q->first();
        $token = strtoupper(trim((string) $token));

        return $pr && $pr->token && hash_equals($pr->token, $token) ? $pr : null;
    }

    /** Daftar barang PR, hanya diberikan bila tokennya cocok. */
    public function ambilPr(Request $request)
    {
        $pr = $this->prDenganToken($request->input('quotation_id'), $request->input('token'));
        if (! $pr) {
            return response()->json(['pesan' => 'No PR atau token tidak cocok.'], 422);
        }

        $pr->load(['items.product', 'suppliers.supplier', 'suppliers.items']);
        $qs = $pr->suppliers->first();
        $harga = $qs ? $qs->items->keyBy('product_id') : collect();

        return response()->json([
            'supplier' => $qs?->supplier?->nama_supplier ?? $qs?->supplier?->name ?? '-',
            'baris' => $pr->items->map(function ($it) use ($harga) {
                $h = (float) ($harga->get($it->product_id)->price ?? 0);

                return ['produk' => $it->product->name ?? '-', 'qty' => (float) $it->qty, 'harga' => $h, 'subtotal' => $h * (float) $it->qty];
            })->values(),
        ]);
    }

    /** PO dari Purchase Request: isinya diambil dari PR di server, bukan dari isian form. */
    private function simpanDariPr(Request $request)
    {
        abort_unless(Auth::check(), 403);
        $quotationController = app(QuotationController::class);

        $hasil = DB::transaction(function () use ($request, $quotationController) {
            $pr = $this->prDenganToken($request->input('quotation_id'), $request->input('token'), true);
            if (! $pr) {
                return null;
            }
            $pr->load(['items', 'suppliers.items']);

            return [$pr, $quotationController->buatPo($pr, $pr->suppliers->first()?->supplier_id)];
        });

        if (! $hasil) {
            return redirect()->route('po.index')->with('error', 'No PR atau token tidak cocok, atau PR sudah dibuatkan PO.');
        }

        [$pr, $po] = $hasil;
        $email = $quotationController->kirimEmailPo($pr, $po);

        return redirect()->route('po.show', $po->id)
            ->with('success', 'PO #' . $po->id . ' dibuat dari ' . $pr->number . '. ' . ($email['pesan'] ?? ''));
    }

    public function store(Request $request)
    {
        if ($request->filled('quotation_id')) {
            return $this->simpanDariPr($request);
        }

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
        $asalPr = $po->quotation_id ?? null;
        $po->delete();

        // PO dari Purchase Request dihapus: PR-nya bisa dipakai lagi
        if ($asalPr && ! PurchaseOrder::where('quotation_id', $asalPr)->exists()) {
            Quotation::where('id', $asalPr)->where('status', 'created PO')->update(['status' => 'approved']);
        }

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
