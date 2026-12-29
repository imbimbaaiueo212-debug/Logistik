<?php

namespace App\Modules\OrderManual\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyalurkan ID Pesanan (biMBA Shop) yang terisi BELAKANGAN ke semua tabel turunan order Manual Modul:
 * Rekap Aktual / Picking / QC / Packing Manual. Saat order diproses, ID disalin sekali (bisa masih kosong);
 * kelas ini memperbaruinya setelah ID ada.
 *
 * Penautan lewat No PL (PL-MM-...), bukan manual_order_id, karena tabel manual_realisasi / manual_pickings
 * juga dipakai order Manual jenis lain dan nomor id-nya bisa bentrok.
 */
class PropagasiIdPesan
{
    /** @param int[] $orderIds id baris manual_modul_orders */
    public static function terapkan(array $orderIds, ?string $idShop): void
    {
        $orderIds = array_values(array_filter($orderIds));
        $idShop = $idShop === null ? null : trim($idShop);
        if (! $orderIds || ! Schema::hasTable('manual_modul_realisasis')) {
            return;
        }

        $noPl = DB::table('manual_modul_realisasis')->whereIn('manual_modul_order_id', $orderIds)
            ->whereNotNull('no_pl')->pluck('no_pl')->unique()->values()->all();
        if (! $noPl) {
            return;
        }

        foreach (['manual_realisasi', 'manual_pickings', 'manual_qc_outgoings', 'manual_packings'] as $tb) {
            if (! Schema::hasTable($tb) || ! Schema::hasColumn($tb, 'no_pl')) {
                continue;
            }
            $set = [];
            foreach (['id_pesan', 'no_ps'] as $kol) {
                if (Schema::hasColumn($tb, $kol)) {
                    $set[$kol] = $idShop;
                }
            }
            if ($set) {
                DB::table($tb)->whereIn('no_pl', $noPl)->update($set);
            }
        }

        // baris barang picking manual juga menyimpan no_ps
        if (Schema::hasTable('manual_picking_items') && Schema::hasColumn('manual_picking_items', 'no_ps') && Schema::hasTable('manual_pickings')) {
            $pickId = DB::table('manual_pickings')->whereIn('no_pl', $noPl)->pluck('id')->all();
            if ($pickId) {
                DB::table('manual_picking_items')->whereIn('manual_picking_id', $pickId)->update(['no_ps' => $idShop]);
            }
        }
    }
}
