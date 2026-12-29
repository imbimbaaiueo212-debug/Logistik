<?php

namespace App\Modules\Distribusi\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Modules\Distribusi\Models\ReturnDistribution;
use App\Modules\Distribusi\Models\ReturnDistributionItem;
use App\Modules\Distribusi\Models\Distribution;
use App\Modules\Stok\Models\Stock;
use App\Modules\Master\Models\Warehouse;
use App\Modules\Stok\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class ReturnDistributionController extends Controller
{
    public function index()
    {
        $returns = ReturnDistribution::with('warehouse')->latest()->get();
        return view('distribusi::return_distribution.index', compact('returns'));
    }

    public function create()
    {
        $distributions = Distribution::where('status', 'approved')->get();
        return view('distribusi::return_distribution.create', compact('distributions'));
    }

    public function getItems($distributionId)
    {
        $items = Distribution::with('items.product')
            ->findOrFail($distributionId)
            ->items;

        return response()->json($items);
    }

    public function store(Request $request)
    {
        DB::transaction(function () use ($request) {

            $return = ReturnDistribution::create([
                'distribution_id' => $request->distribution_id,
                'warehouse_id' => $request->warehouse_id,
                'date' => now(),
                'status' => 'pending'
            ]);

            foreach ($request->items as $item) {

                if (($item['qty'] ?? 0) <= 0) continue;

                ReturnDistributionItem::create([
                    'return_distribution_id' => $return->id,
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'reason' => $item['reason'] ?? null
                ]);
            }
        });

        return redirect()->route('return-distribution.index')
            ->with('success', 'Return dibuat');
    }

    public function approve($id, \App\Modules\Stok\Services\StockService $stok)
    {
        try {
            DB::transaction(function () use ($id, $stok) {

                $return = ReturnDistribution::with('items')->lockForUpdate()->findOrFail($id);

                if ($return->status != 'pending') {
                    throw new \Exception('Sudah diproses');
                }

                $gudangReject = null;

                foreach ($return->items as $item) {

                    // item dengan alasan = barang rusak/reject -> ke gudang reject + daftar Reject Management
                    if (!empty($item->reason)) {
                        $gudangReject = $gudangReject ?: $stok->rejectWarehouse();

                        $stok->move(
                            $item->product_id,
                            $gudangReject->id,
                            $item->qty,
                            \App\Modules\Stok\Enums\StockMovementType::RETURN,
                            'return_distribution',
                            $return->id,
                            $item->reason
                        );

                        \App\Modules\Stok\Models\RejectItem::create([
                            'product_id' => $item->product_id,
                            'warehouse_id' => $return->warehouse_id,   // gudang asal (tujuan bila di-repair)
                            'qty' => $item->qty,
                            'reason' => $item->reason,
                            'status' => 'pending',
                        ]);
                    } else {
                        // barang bagus -> kembali ke stok gudang
                        $stok->move(
                            $item->product_id,
                            $return->warehouse_id,
                            $item->qty,
                            \App\Modules\Stok\Enums\StockMovementType::RETURN,
                            'return_distribution',
                            $return->id
                        );
                    }
                }

                $return->update([
                    'status' => 'approved',
                    'approved_at' => now()
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Return disetujui');
    }

    public function edit($id)
{
    $return = ReturnDistribution::with('items.product')->findOrFail($id);

    if ($return->status != 'pending') {
        return back()->with('error', 'Tidak bisa edit');
    }

    $distributions = Distribution::all();
    $warehouses = Warehouse::operasional()->get();

    return view('distribusi::return_distribution.edit', compact('return','distributions','warehouses'));
}

    public function update(Request $request, $id)
    {
        $return = ReturnDistribution::with('items')->findOrFail($id);

        if ($return->status != 'pending') {
            return back()->with('error', 'Sudah diproses');
        }

        DB::transaction(function () use ($request, $return) {

            $return->update([
                'distribution_id' => $request->distribution_id,
                'warehouse_id' => $request->warehouse_id
            ]);

            $return->items()->delete();

            foreach ($request->items as $item) {

                if (($item['qty'] ?? 0) <= 0) continue;

                ReturnDistributionItem::create([
                    'return_distribution_id' => $return->id,
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'reason' => $item['reason'] ?? null
                ]);
            }
        });

        return redirect()->route('return-distribution.index')
            ->with('success', 'Return diupdate');
    }
}