<?php

namespace App\Modules\Distribusi\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Modules\Distribusi\Models\Distribution;
use App\Modules\Distribusi\Models\DistributionItem;
use App\Modules\Master\Models\Warehouse;
use App\Modules\Stok\Models\Stock;
use App\Modules\Stok\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class DistributionController extends Controller
{
    public function index()
    {
        $distributions = Distribution::with('warehouse')->latest()->get();
        return view('distribusi::distribution.index', compact('distributions'));
    }

    public function create()
    {
        $warehouses = Warehouse::operasional()->get();
        return view('distribusi::distribution.create', compact('warehouses'));
    }

    public function getStock($warehouseId)
    {
        $stocks = Stock::with('product')
            ->where('warehouse_id', $warehouseId)
            ->where('qty', '>', 0)
            ->get();

        return response()->json($stocks);
    }

    public function store(Request $request)
    {
        DB::transaction(function () use ($request) {

            $distribution = Distribution::create([
                'warehouse_id' => $request->warehouse_id,
                'destination' => $request->destination,
                'date' => now(),
                'status' => 'pending'
            ]);

            foreach ($request->items as $item) {

                if (($item['qty'] ?? 0) <= 0) continue;

                DistributionItem::create([
                    'distribution_id' => $distribution->id,
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty']
                ]);
            }
        });

        return redirect()->route('distribution.index')
            ->with('success', 'Request distribusi dibuat');
    }

    public function show($id)
    {
        $distribution = Distribution::with('items.product', 'warehouse')->findOrFail($id);
        return view('distribusi::distribution.show', compact('distribution'));
    }

    public function approve($id, \App\Modules\Stok\Services\StockService $stok)
    {
        try {
            DB::transaction(function () use ($id, $stok) {

                $distribution = Distribution::with('items')->lockForUpdate()->findOrFail($id);

                if ($distribution->status != 'pending') {
                    throw new \Exception('Sudah diproses');
                }

                foreach ($distribution->items as $item) {
                    // keluar lewat StockService: cek stok, kunci baris, cek freeze, catat movement
                    $stok->stockOut($item->product_id, $distribution->warehouse_id, $item->qty, $distribution->id);
                }

                $distribution->update([
                    'status' => 'approved',
                    'approved_at' => now()
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Distribusi disetujui');
    }

    public function reject($id)
    {
        $distribution = Distribution::findOrFail($id);

        if ($distribution->status != 'pending') {
            return back()->with('error', 'Sudah diproses');
        }

        $distribution->update(['status' => 'rejected']);

        return back()->with('success', 'Distribusi ditolak');
    }

    public function edit($id)
{
    $distribution = Distribution::with('items.product')->findOrFail($id);
    $warehouses = Warehouse::operasional()->get();

    // ❌ tidak boleh edit kalau sudah approve
    if ($distribution->status != 'pending') {
        return back()->with('error', 'Distribusi sudah diproses, tidak bisa diedit');
    }

    return view('distribusi::distribution.edit', compact('distribution', 'warehouses'));
}
public function update(Request $request, $id)
{
    $distribution = Distribution::with('items')->findOrFail($id);

    // ❌ tidak boleh edit kalau sudah approve
    if ($distribution->status != 'pending') {
        return back()->with('error', 'Distribusi sudah diproses');
    }

    DB::transaction(function () use ($request, $distribution) {

        // 🔥 UPDATE HEADER
        $distribution->update([
            'warehouse_id' => $request->warehouse_id,
            'destination' => $request->destination,
        ]);

        // 🔥 HAPUS ITEM LAMA
        $distribution->items()->delete();

        // 🔥 SIMPAN ULANG ITEM
        foreach ($request->items as $item) {

            if (($item['qty'] ?? 0) <= 0) continue;

            // 🔥 VALIDASI STOK
            $stock = Stock::where('warehouse_id', $request->warehouse_id)
                ->where('product_id', $item['product_id'])
                ->first();

            if (!$stock || $stock->qty < $item['qty']) {
                throw new \Exception("Stok tidak cukup saat update");
            }

            DistributionItem::create([
                'distribution_id' => $distribution->id,
                'product_id' => $item['product_id'],
                'qty' => $item['qty']
            ]);
        }
    });

    return redirect()->route('distribution.index')
        ->with('success', 'Distribusi berhasil diupdate');
}
}