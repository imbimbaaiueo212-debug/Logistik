<?php

namespace App\Modules\OrderManual\Services;

use App\Modules\Import\Models\BimbashopOrder;
use App\Modules\OrderManual\Models\ManualModulOrder;
use Illuminate\Support\Facades\DB;

/**
 * Mencocokkan order Pasif (Import Memo Pasif dan Create Manual jenis Pasif) yang ID Pesanannya masih kosong
 * dengan order biMBA Shop. Kunci: No Cab + nama unit + SKU. Akhiran JKTP pada SKU diabaikan di kedua sisi
 * (di Shop SKU ditulis B1BJKTP, di order tersimpan B1B).
 */
class PasifShopCocok
{
    public static function kodeSku(?string $s): string
    {
        return preg_replace('/JKTP$/', '', strtoupper(trim((string) $s)));
    }

    /** @return array{cocok:int,belum:int} */
    public static function jalankan(): array
    {
        $memo = ManualModulOrder::whereNotNull('jenis_pasif')
            ->where(fn ($q) => $q->whereNull('order_id')->orWhere('order_id', ''))
            ->get()->groupBy('manual_id');

        $dipakai = ManualModulOrder::whereNotNull('order_id')->where('order_id', '!=', '')->pluck('order_id')->unique()->flip();

        $cocok = 0;
        $belum = 0;
        foreach ($memo as $manualId => $rows) {
            $h = $rows->first();
            $cab = ltrim(trim((string) $h->billing_last_name), '0');
            $namaNorm = PasifUnitMatcher::norm($h->billing_first_name ?: $h->customer_name);
            if ($cab === '' && $namaNorm === '') {
                $belum++;
                continue;
            }
            $skuMemo = $rows->pluck('product_sku')->filter()->map(fn ($s) => self::kodeSku($s))->filter()->unique()->values();
            if ($skuMemo->isEmpty()) {
                $belum++;
                continue;
            }

            $q = BimbashopOrder::query()->whereNotNull('order_id');
            if ($cab !== '') {
                $q->where(function ($w) use ($cab) {
                    $w->where('billing_last_name', $cab)
                      ->orWhereRaw("TRIM(LEADING '0' FROM billing_last_name) = ?", [$cab]);
                });
            } else {
                $q->where('billing_first_name', 'like', '%' . trim((string) ($h->billing_first_name ?: $h->customer_name)) . '%');
            }
            if ($h->created_at) {
                $q->where('order_date', '>=', $h->created_at->copy()->subDay());
            }

            $terbaik = null;
            $skorTerbaik = 0;
            foreach ($q->get(['order_id', 'order_date', 'status', 'billing_first_name', 'item_sku'])->groupBy('order_id') as $oid => $items) {
                if (isset($dipakai[(string) $oid])) {
                    continue;
                }
                $nama = PasifUnitMatcher::norm($items->first()->billing_first_name);
                $namaOk = $nama === $namaNorm || ($nama !== '' && $namaNorm !== '' && levenshtein(substr($nama, 0, 200), substr($namaNorm, 0, 200)) <= 2);
                if (! $namaOk) {
                    continue;
                }
                $skuShop = $items->pluck('item_sku')->filter()->map(fn ($s) => self::kodeSku($s))->unique();
                $skor = $skuMemo->intersect($skuShop)->count() / max(1, $skuMemo->count());
                if ($skor < 0.5) {
                    continue;
                }
                if ($skor > $skorTerbaik || ($skor === $skorTerbaik && $terbaik && $items->first()->order_date < $terbaik->first()->order_date)) {
                    $skorTerbaik = $skor;
                    $terbaik = $items;
                }
            }

            if (! $terbaik) {
                $belum++;
                continue;
            }

            $shop = $terbaik->first();
            ManualModulOrder::where('manual_id', $manualId)->update([
                'order_id'         => (string) $shop->order_id,
                'order_date'       => $shop->order_date ?: $h->order_date,
                'status_bimbashop' => strtolower(trim((string) $shop->status)),
                'catatan'          => DB::raw("CONCAT(COALESCE(catatan,''), '\n[COCOK SHOP] " . now()->format('d/m/Y H:i') . "')"),
            ]);
            PropagasiIdPesan::terapkan($rows->pluck('id')->all(), (string) $shop->order_id);
            $dipakai[(string) $shop->order_id] = true;
            $cocok++;
        }

        return ['cocok' => $cocok, 'belum' => $belum];
    }
}
