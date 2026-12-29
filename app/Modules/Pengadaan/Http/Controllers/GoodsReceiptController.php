<?php

namespace App\Modules\Pengadaan\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Support\Facades\DB;
use App\Modules\Pengadaan\Models\PurchaseOrder;
use App\Modules\Pengadaan\Models\GoodsReceipt;
use App\Modules\Pengadaan\Models\GoodsReceiptItem;
use App\Modules\Master\Models\Warehouse;
use App\Modules\Stok\Models\RejectItem;
use Illuminate\Http\Request;

class GoodsReceiptController extends Controller
{
    public function index()
    {
        $receipts = GoodsReceipt::with(['items.product', 'purchaseOrder'])->latest()->get();
        return view('pengadaan::gr.index', compact('receipts'));
    }

    public function create()
{
    $pos = PurchaseOrder::with('items')
        ->get()
        ->filter(function ($po) {
            return $po->status !== 'Completed';
        });

    $warehouses = Warehouse::all();

    return view('pengadaan::gr.create', compact('pos', 'warehouses'));
}

    public function getPO($id)
    {
        $po = PurchaseOrder::with('items.product')->find($id);
        return response()->json($po);
    }

    /*
    |--------------------------------------------------
    | STORE (TANPA STOCK!)
    |--------------------------------------------------
    */
    public function store(Request $request)
{
    $request->validate([
        'po_id' => 'required|exists:purchase_orders,id',
    ]);

    // minimal satu item dengan qty > 0 (kalau tidak, GR kosong akan terbuat)
    $items = collect($request->input('items', []))
        ->filter(fn ($i) => (int) ($i['qty'] ?? 0) > 0 && ! empty($i['product_id']));

    if ($items->isEmpty()) {
        return back()->withInput()->with('error', 'Isi minimal satu item dengan jumlah lebih dari 0');
    }

    try {
    DB::transaction(function () use ($request, $items) {

        $stok = app(\App\Modules\Stok\Services\StockService::class);

        // barang yang baru datang masuk ke Gudang Pabrikasi dulu (menunggu dicek pabrikasi)
        $pabrikasi = $stok->pabrikasiWarehouse();

        $gr = GoodsReceipt::create([
            'purchase_order_id' => $request->po_id,
            'date' => now(),
            'warehouse_id' => $pabrikasi->id,
        ]);

        foreach ($items as $item) {
            GoodsReceiptItem::create([
                'goods_receipt_id' => $gr->id,
                'product_id'       => $item['product_id'],
                'qty_received'     => (int) $item['qty'],
                'price'            => $item['price'] ?? 0,
                'qty_ok'           => 0,
                'qty_reject'       => 0,
                'qc_status'        => 'pending',
            ]);

            $stok->move(
                (int) $item['product_id'],
                $pabrikasi->id,
                (int) $item['qty'],
                \App\Modules\Stok\Enums\StockMovementType::IN,
                'GR_MASUK',
                $gr->id,
                'Barang datang, menunggu cek pabrikasi'
            );
        }
    });
    } catch (\Exception $e) {
        return back()->withInput()->with('error', $e->getMessage());
    }

    return redirect()->route('gr.index')
        ->with('success', 'Stok masuk dicatat di Gudang Pabrikasi. Lanjut Cek Pabrikasi.');
}

    /*
    |--------------------------------------------------
    | QC PAGE
    |--------------------------------------------------
    */
    public function qcPage($id)
    {
        $gr = GoodsReceipt::with('items.product')->findOrFail($id);
        $alurBaru = $this->sudahMasukPabrikasi($gr->id);
        $gudangTujuan = Warehouse::orderBy('id')->get()->filter(fn ($w) => $w->bisaJadiTujuanCek())->values();
        return view('pengadaan::gr.qc', compact('gr', 'alurBaru', 'gudangTujuan'));
    }

    /*
    |--------------------------------------------------
    | QC PROCESS (INI INTI NYA)
    |--------------------------------------------------
    */
    public function qc(Request $request, $id)
    {
        $item = GoodsReceiptItem::with('receipt')->findOrFail($id);

        $baru = $this->sudahMasukPabrikasi($item->receipt->id);

        $tujuanQty = [];   // [warehouse_id => qty]  (alur baru)

        if ($baru) {
            $request->validate([
                'tujuan'     => 'nullable|array',
                'tujuan.*'   => 'nullable|integer|min:0',
                'qty_reject' => 'nullable|integer|min:0',
            ]);

            foreach ((array) $request->input('tujuan', []) as $gid => $q) {
                $q = (int) $q;
                if ($q > 0) {
                    $tujuanQty[(int) $gid] = $q;
                }
            }
            $qRej = (int) $request->qty_reject;
            $qOk  = array_sum($tujuanQty);
        } else {
            $request->validate([
                'qty_ok' => 'required|integer|min:0',
                'qty_reject' => 'required|integer|min:0',
            ]);
            $qOk  = (int) $request->qty_ok;
            $qRej = (int) $request->qty_reject;
        }

        // jangan QC 2x
        if ($item->qc_status === 'done') {
            return response()->json(['error' => 'Sudah dicek'], 400);
        }

        // total harus sama dengan jumlah diterima
        if (($qOk + $qRej) != $item->qty_received) {
            return response()->json(['error' => 'Total tidak sesuai'], 400);
        }

        try {
            DB::transaction(function () use ($item, $request, $baru, $qOk, $qRej, $tujuanQty) {

                $stok = app(\App\Modules\Stok\Services\StockService::class);

                // 1. status QC
                $item->update([
                    'qty_ok' => $qOk,
                    'qty_reject' => $qRej,
                    'qc_status' => 'done',
                ]);

                $tipe = \App\Modules\Stok\Enums\StockMovementType::class;
                $gr   = $item->receipt;

                if ($baru) {
                    // ALUR BARU: dari Gudang Pabrikasi -> Logistik (-LG) / Jakarta (-JKT) / Jakarta Pasif (-JKTP) / Reject
                    $asal = (int) $gr->warehouse_id;

                    foreach ($tujuanQty as $gid => $q) {
                        $g = \App\Modules\Master\Models\Warehouse::find($gid);

                        if (! $g || ! $g->bisaJadiTujuanCek()) {
                            throw new \Exception('Gudang tujuan tidak valid');
                        }

                        $ket = 'Lolos cek pabrikasi -> ' . $g->name . ($g->jenisSku() ? ' (' . $g->jenisSku() . ')' : '');
                        $stok->move($item->product_id, $asal, $q, $tipe::TRANSFER_OUT, 'GR_CEK', $gr->id, $ket);
                        $stok->move($item->product_id, $g->id, $q, $tipe::TRANSFER_IN, 'GR_CEK', $gr->id, $ket);
                    }

                    if ($qRej > 0) {
                        $gudangReject = $stok->rejectWarehouse();
                        $stok->move($item->product_id, $asal, $qRej, $tipe::TRANSFER_OUT, 'GR_REJECT', $gr->id, $request->reason ?? 'Reject saat cek pabrikasi');
                        $stok->move($item->product_id, $gudangReject->id, $qRej, $tipe::TRANSFER_IN, 'GR_REJECT', $gr->id, $request->reason ?? 'Reject saat cek pabrikasi');

                        // tujuan bila barang di-repair: Logistik kalau ada, kalau tidak kembali ke Pabrikasi
                        try { $tujuanRepair = $stok->logistikWarehouse()->id; }
                        catch (\Exception $e) { $tujuanRepair = $asal; }

                        RejectItem::create([
                            'product_id' => $item->product_id,
                            'warehouse_id' => $tujuanRepair,
                            'qty' => $qRej,
                            'reason' => $request->reason ?? null,
                            'status' => 'pending'
                        ]);
                    }
                } else {
                    // DATA LAMA (dibuat sebelum alur Pabrikasi): perilaku lama
                    if ($qOk > 0) {
                        $stok->stockIn($item->product_id, $gr->warehouse_id, $qOk, $gr->id);
                    }

                    if ($qRej > 0) {
                        $gudangReject = $stok->rejectWarehouse();
                        $stok->move($item->product_id, $gudangReject->id, $qRej, $tipe::IN, 'GR_REJECT', $gr->id, $request->reason ?? 'Reject saat QC penerimaan');

                        RejectItem::create([
                            'product_id' => $item->product_id,
                            'warehouse_id' => $gr->warehouse_id,
                            'qty' => $qRej,
                            'reason' => $request->reason ?? null,
                            'status' => 'pending'
                        ]);
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'redirect' => route('gr.index')
        ]);
    }

    /*
    |--------------------------------------------------
    | DELETE (HANYA YANG BELUM QC)
    |--------------------------------------------------
    */
    public function destroy($id)
    {
        $gr = GoodsReceipt::with('items')->findOrFail($id);

        foreach ($gr->items as $item) {
            if ($item->qc_status === 'done') {
                return back()->with('error', 'Tidak bisa hapus, sudah QC');
            }
        }

        try {
            DB::transaction(function () use ($gr) {
                // batalkan stok di Gudang Pabrikasi (khusus data alur baru)
                if ($this->sudahMasukPabrikasi($gr->id)) {
                    $stok = app(\App\Modules\Stok\Services\StockService::class);
                    foreach ($gr->items as $item) {
                        $stok->move($item->product_id, (int) $gr->warehouse_id, (int) $item->qty_received,
                            \App\Modules\Stok\Enums\StockMovementType::OUT, 'GR_MASUK_BATAL', $gr->id, 'Stok masuk dibatalkan');
                    }
                }

                $gr->items()->delete();
                $gr->delete();
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('gr.index')
            ->with('success', 'Data berhasil dihapus');
    }

    public function edit($id)
{
    $gr = GoodsReceipt::with('items.product')->findOrFail($id);

    // ❌ CEK SUDAH QC
    foreach ($gr->items as $item) {
        if ($item->qc_status == 'done') {
            return back()->with('error', 'Tidak bisa edit, sudah QC');
        }
    }

    $pos = PurchaseOrder::all();
    $warehouses = Warehouse::all();

    return view('pengadaan::gr.edit', compact('gr', 'pos', 'warehouses'));
}

public function update(Request $request, $id)
{
    $gr = GoodsReceipt::with('items')->findOrFail($id);

    // ❌ CEK SUDAH QC
    foreach ($gr->items as $item) {
        if ($item->qc_status == 'done') {
            return back()->with('error', 'Tidak bisa update, sudah QC');
        }
    }

    if (collect($request->input('items', []))->filter(fn ($i) => (int) ($i['qty'] ?? 0) > 0)->isEmpty()) {
        return back()->withInput()->with('error', 'Isi minimal satu item dengan jumlah lebih dari 0');
    }

    try {
    DB::transaction(function () use ($request, $gr) {

        $stok  = app(\App\Modules\Stok\Services\StockService::class);
        $baru  = $this->sudahMasukPabrikasi($gr->id);
        $tipe  = \App\Modules\Stok\Enums\StockMovementType::class;

        // 🔥 stok lama di Gudang Pabrikasi dibatalkan dulu (alur baru)
        if ($baru) {
            foreach ($gr->items as $lama) {
                $stok->move($lama->product_id, (int) $gr->warehouse_id, (int) $lama->qty_received,
                    $tipe::OUT, 'GR_MASUK_BATAL', $gr->id, 'Stok masuk diubah');
            }
        }

        // 🔥 HAPUS ITEM LAMA (PO & gudang tidak diubah dari form edit)
        $gr->items()->delete();

        // 🔥 INSERT ULANG
        foreach ($request->items as $item) {

            $qty = (int) ($item['qty'] ?? 0);

            if ($qty <= 0) continue;

            GoodsReceiptItem::create([
                'goods_receipt_id' => $gr->id,
                'product_id'       => $item['product_id'],
                'qty_received'     => $qty,
                'price'            => $item['price'] ?? 0,
                'qty_ok'           => 0,
                'qty_reject'       => 0,
                'qc_status'        => 'pending',
            ]);

            if ($baru) {
                $stok->move((int) $item['product_id'], (int) $gr->warehouse_id, $qty,
                    $tipe::IN, 'GR_MASUK', $gr->id, 'Barang datang, menunggu cek pabrikasi');
            }
        }
    });
    } catch (\Exception $e) {
        return back()->withInput()->with('error', $e->getMessage());
    }

    return redirect()->route('gr.index')
        ->with('success', 'Stok masuk berhasil diubah');
}

    /** Apakah GR ini memakai alur baru (barang tercatat di Gudang Pabrikasi saat datang)? */
    private function sudahMasukPabrikasi($grId): bool
    {
        return \App\Modules\Stok\Models\StockMovement::where('reference_type', 'GR_MASUK')
            ->where('reference_id', $grId)->exists();
    }
}
