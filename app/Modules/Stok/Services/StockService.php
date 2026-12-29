<?php

namespace App\Modules\Stok\Services;

use App\Modules\Master\Models\Warehouse;
use App\Modules\Stok\Models\Stock;
use App\Modules\Stok\Models\StockMovement;
use App\Modules\Stok\Enums\StockMovementType;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Gudang khusus barang reject (satu-satunya sumber, dipakai Penerimaan/QC, Retur Distribusi, dan Reject Management).
     * Urutan: kode REJECT -> gudang lama ber-ID 99 (data lama) -> dibuat baru.
     */
    public function rejectWarehouse(): Warehouse
    {
        $w = Warehouse::whereRaw('LOWER(code) = ?', ['reject'])->first()
            ?? Warehouse::find(99);

        return $w ?: Warehouse::create(['name' => 'Gudang Reject', 'code' => 'REJECT']);
    }

    /**
     * Gudang Pabrikasi: tempat barang datang menunggu dicek pabrikasi (belum siap distribusi).
     * Urutan: kode PABRIKASI -> nama mengandung "pabrikasi" -> dibuat baru.
     */
    public function pabrikasiWarehouse(): Warehouse
    {
        $w = Warehouse::whereRaw('LOWER(code) = ?', ['pabrikasi'])->first()
            ?? Warehouse::whereRaw('LOWER(name) LIKE ?', ['%pabrikasi%'])->first();

        return $w ?: Warehouse::create(['name' => 'Gudang Pabrikasi', 'code' => 'PABRIKASI']);
    }

    /**
     * Gudang Logistik: tujuan barang yang lolos cek pabrikasi.
     * Urutan: kode LOGISTIK -> nama mengandung "logistik" (bukan pabrikasi/reject).
     */
    public function logistikWarehouse(): Warehouse
    {
        $w = Warehouse::whereRaw('LOWER(code) = ?', ['logistik'])->first()
            ?? Warehouse::whereRaw('LOWER(name) LIKE ?', ['%logistik%'])
                ->whereRaw('LOWER(name) NOT LIKE ?', ['%pabrikasi%'])
                ->whereRaw('LOWER(name) NOT LIKE ?', ['%reject%'])
                ->orderBy('id')->first();

        if (! $w) {
            throw new \Exception('Gudang Logistik belum ada di Master Gudang. Tambahkan gudang bernama "Logistik" (atau kode LOGISTIK) dulu.');
        }

        return $w;
    }

    /**
     * Core movement function (SEMUA lewat sini)
     *
     * $abaikanFreeze hanya untuk penyesuaian Stock Opname (gudang memang sedang dibekukan).
     */
    public function move(
        int $productId,
        int $warehouseId,
        int $qty,
        string $type,
        ?string $refType = null,
        ?int $refId = null,
        ?string $notes = null,
        bool $abaikanFreeze = false
    ) {
        return DB::transaction(function () use (
            $productId, $warehouseId, $qty, $type, $refType, $refId, $notes, $abaikanFreeze
        ) {

            // Gudang yang sedang opname tidak boleh ada transaksi
            if (! $abaikanFreeze) {
                $gudang = Warehouse::find($warehouseId);
                if ($gudang && $gudang->is_freeze) {
                    throw new \Exception("Gudang {$gudang->name} sedang opname, transaksi dikunci");
                }
            }

            // AUTO arah qty (+ / -)
            $qty = StockMovementType::normalizeQty($type, $qty);

            // Ambil atau buat stock (dikunci agar aman dari transaksi bersamaan)
            $stock = Stock::lockForUpdate()->firstOrCreate(
                [
                    'product_id' => $productId,
                    'warehouse_id' => $warehouseId
                ],
                ['qty' => 0]
            );

            $before = $stock->qty;
            $after = $before + $qty;

            // Validasi stok minus (semua pengurangan, termasuk penyesuaian)
            if ($qty < 0 && $after < 0) {
                throw new \Exception("Stock tidak mencukupi untuk produk ID {$productId}");
            }

            $stock->update(['qty' => $after]);

            StockMovement::create([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'type' => $type,
                'qty' => $qty,
                'stock_before' => $before,
                'stock_after' => $after,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'notes' => $notes,
                'created_by' => auth()->id(),
            ]);

            return $after;
        });
    }

    /** Barang masuk dari Penerimaan (GR) yang lolos QC */
    public function stockIn($productId, $warehouseId, $qty, $refId = null)
    {
        return $this->move($productId, $warehouseId, $qty, StockMovementType::IN, 'GR', $refId);
    }

    /** Barang keluar karena distribusi */
    public function stockOut($productId, $warehouseId, $qty, $refId = null)
    {
        return $this->move($productId, $warehouseId, $qty, StockMovementType::OUT, 'DISTRIBUTION', $refId);
    }

    /** Transfer antar gudang */
    public function transfer($productId, $fromWarehouse, $toWarehouse, $qty, $refId = null)
    {
        DB::transaction(function () use ($productId, $fromWarehouse, $toWarehouse, $qty, $refId) {
            $this->move($productId, $fromWarehouse, $qty, StockMovementType::TRANSFER_OUT, 'TRANSFER', $refId);
            $this->move($productId, $toWarehouse, $qty, StockMovementType::TRANSFER_IN, 'TRANSFER', $refId);
        });
    }

    /** Penyesuaian Stock Opname (bisa + atau -). Gudang opname memang sedang dibekukan. */
    public function adjustment(array $data)
    {
        $qty = $data['type'] === 'in'
            ? abs($data['qty'])
            : -abs($data['qty']);

        return $this->move(
            $data['product_id'],
            $data['warehouse_id'],
            $qty,
            StockMovementType::ADJUSTMENT,
            $data['reference_type'] ?? 'stock_opname',
            $data['reference_id'] ?? null,
            $data['note'] ?? 'Stock Opname Adjustment',
            true
        );
    }
}
