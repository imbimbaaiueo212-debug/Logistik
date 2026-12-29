<?php

namespace App\Modules\Stok\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Modules\Stok\Models\StockMovement;
use App\Modules\Master\Models\Product;
use App\Modules\Master\Models\Warehouse;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $query = StockMovement::with([
            'product',
            'warehouse',
            'user'
        ]);

        // 🔍 FILTER PRODUK
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // 🔍 FILTER GUDANG
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        // 🔍 FILTER TYPE
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // 🔍 FILTER TANGGAL
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // 🔥 ORDER + PAGINATION
        $movements = $query->orderBy('created_at', 'desc')->paginate(20);

        // 🔥 FORMAT DATA UNTUK VIEW (BIAR GA RIBET DI BLADE)
        $movements->getCollection()->transform(function ($m) {

            // arah mengikuti tanda qty
            $m->qty_masuk = $m->qty > 0 ? $m->qty : 0;
            $m->qty_keluar = $m->qty < 0 ? abs($m->qty) : 0;

            return $m;
        });

        // dropdown
        $products = Product::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('name')->get();

        return view('stok::stock_movements.index', compact(
            'movements',
            'products',
            'warehouses'
        ));
    }

    /**
     * DETAIL (AUDIT)
     */
    public function show($id)
    {
        $movement = StockMovement::with([
            'product',
            'warehouse',
            'user'
        ])->findOrFail($id);

        // arah mengikuti tanda qty
        $movement->qty_masuk = $movement->qty > 0 ? $movement->qty : 0;
        $movement->qty_keluar = $movement->qty < 0 ? abs($movement->qty) : 0;

        return view('stok::stock_movements.show', compact('movement'));
    }
}