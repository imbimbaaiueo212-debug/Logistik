<?php

namespace App\Modules\Order\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Minimum order per item untuk pesanan stokis/unit (mis. Pic Card = 500).
 * Batas disimpan di products.min_order. Per SKU (qty SKU yang sama dalam satu order dijumlahkan).
 * Aman dipakai sebelum SQL kolom baru dijalankan: bila kolom/tabel belum ada, tidak ada yang ditolak.
 */
final class MinimumOrder
{
    private const AKHIRAN_RUMAH = '/-(JKTP|JKTA|JKT|LGP|LG|SGN|DLC|EBT|INV|BSS)$/i';

    public static function aktif(): bool
    {
        static $ada = null;

        return $ada ??= Schema::hasColumn('products', 'min_order');
    }

    /** SKU tanpa akhiran rumah: "PCA7K1A-JKT" -> "PCA7K1A". */
    public static function dasarSku(?string $sku): string
    {
        return strtoupper(trim((string) preg_replace(self::AKHIRAN_RUMAH, '', trim((string) $sku))));
    }

    /**
     * Daftar batas: SKU dasar (huruf besar) => minimum. Hanya produk yang punya min_order.
     * @param  array<int,string>  $skus
     */
    public static function batas(array $skus): array
    {
        if (! self::aktif() || ! $skus) {
            return [];
        }
        $dasar = array_values(array_unique(array_filter(array_map([self::class, 'dasarSku'], $skus))));
        if (! $dasar) {
            return [];
        }

        $hasil = [];
        foreach (array_chunk($dasar, 500) as $bagian) {
            $rows = DB::table('products')->where('min_order', '>', 0)
                ->where(function ($q) use ($bagian) {
                    $q->whereIn(DB::raw('UPPER(TRIM(sku))'), $bagian)->orWhereIn(DB::raw('UPPER(TRIM(label))'), $bagian);
                })
                ->get(['sku', 'label', 'min_order']);
            foreach ($rows as $r) {
                foreach ([$r->sku, $r->label] as $k) {
                    if (filled($k)) {
                        $hasil[strtoupper(trim($k))] = (int) $r->min_order;
                    }
                }
            }
        }

        return $hasil;
    }

    /**
     * Cek satu order. $baris = [['sku' => ..., 'qty' => ...], ...]
     * @return array<int,array{sku:string,qty:int,min:int}> item yang di bawah minimum (kosong = lolos)
     */
    public static function pelanggaran(iterable $baris, ?array $batas = null): array
    {
        $jumlah = [];
        foreach ($baris as $b) {
            $k = self::dasarSku($b['sku'] ?? '');
            if ($k !== '') {
                $jumlah[$k] = ($jumlah[$k] ?? 0) + (int) ($b['qty'] ?? 0);
            }
        }
        $batas ??= self::batas(array_keys($jumlah));

        $salah = [];
        foreach ($jumlah as $sku => $qty) {
            $min = $batas[$sku] ?? 0;
            if ($min > 0 && $qty < $min) {
                $salah[] = ['sku' => $sku, 'qty' => $qty, 'min' => $min];
            }
        }

        return $salah;
    }

    public static function teks(array $salah): string
    {
        return implode('; ', array_map(fn ($s) => "{$s['sku']}: pesan {$s['qty']}, minimum {$s['min']}", $salah));
    }

    /**
     * Untuk Sync: buang order Shop yang item-nya di bawah minimum, catat ke tabel order_ditolak_minimum.
     * $orders = Collection id_pesan => Collection baris BimbashopOrder (item_sku, item_qty).
     */
    public static function saringShop(Collection $orders, string $sumber): Collection
    {
        if (! self::aktif() || $orders->isEmpty() || ! Schema::hasTable('order_ditolak_minimum')) {
            return $orders;
        }

        $semuaSku = [];
        foreach ($orders as $items) {
            foreach ($items as $it) {
                $semuaSku[] = (string) $it->item_sku;
            }
        }
        $batas = self::batas($semuaSku);
        if (! $batas) {
            return $orders;
        }

        $sekarang = now();
        $lolos = [];
        foreach ($orders as $id => $items) {
            $salah = self::pelanggaran(
                $items->map(fn ($it) => ['sku' => $it->item_sku, 'qty' => $it->item_qty])->all(),
                $batas
            );
            if ($salah) {
                $first = $items->first();
                $cust = trim((string) ($first->billing_company ?? '')) ?: trim(($first->billing_first_name ?? '') . ' ' . ($first->billing_last_name ?? ''));
                DB::table('order_ditolak_minimum')->updateOrInsert(
                    ['sumber' => $sumber, 'id_pesan' => (string) $id],
                    ['customer' => $cust ?: null, 'alasan' => self::teks($salah), 'ditolak_pada' => $sekarang, 'updated_at' => $sekarang, 'created_at' => $sekarang]
                );
            } else {
                $lolos[] = (string) $id;
            }
        }

        if ($lolos) {
            DB::table('order_ditolak_minimum')->where('sumber', $sumber)->whereIn('id_pesan', $lolos)->delete();
        }

        return $orders->reject(fn ($items, $id) => ! in_array((string) $id, $lolos, true));
    }
}
