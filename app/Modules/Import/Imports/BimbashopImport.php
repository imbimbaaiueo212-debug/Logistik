<?php

namespace App\Modules\Import\Imports;

use App\Modules\Import\Models\BimbashopOrder;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Import file order biMBA Shop.
 *
 * Kunci baris = order_id + item_sku + item_name (satu order bisa punya banyak item).
 * Import ulang file yang sama memperbarui baris lama, tidak menggandakan.
 *
 * Versi ini bekerja per kelompok 300 baris: SATU query untuk mencari baris yang sudah ada,
 * lalu baris baru di-insert sekaligus. Jauh lebih ringan daripada updateOrCreate per baris
 * (2+ query per baris) yang membuat server kehabisan waktu bila file banyak / besar.
 */
class BimbashopImport implements ToCollection, WithHeadingRow
{
    private const UKURAN_KELOMPOK = 300;

    public int $berhasil = 0;
    public int $gagal = 0;
    public int $dilewati = 0;

    /** Kolom yang dipakai aplikasi tetapi tidak ada di judul kolom file. */
    public array $kolomTidakAda = [];
    /** Kolom yang ada di file tetapi seluruh barisnya kosong. */
    public array $kolomKosong = [];

    private const KOLOM_PENTING = [
        'order_date', 'status', 'order_total', 'ship_total', 'payment_method', 'order_weight',
        'item_sku', 'item_name', 'item_price', 'item_qty',
        'billing_first_name', 'billing_last_name', 'billing_company', 'billing_address_1', 'billing_address_2',
        'billing_city', 'billing_state', 'billing_postcode', 'billing_country', 'billing_phone', 'billing_email',
        'shipping_first_name', 'shipping_last_name', 'shipping_company', 'shipping_address_1', 'shipping_address_2',
        'shipping_city', 'shipping_state', 'shipping_postcode', 'shipping_country', 'shipping_phone',
        'shipping_method', 'bank', 'customer_roles', 'dokan_vendor_name',
    ];

    public function collection(Collection $rows)
    {
        $siap = []; // [kunci => data]; baris kembar dalam satu file: yang terakhir menang

        $this->periksaKolom($rows);

        foreach ($rows as $index => $row) {
            $nomorBaris = $index + 2; // +2 karena heading + index mulai 0

            if (empty($row['order_id']) && empty($row['id'])) {
                $this->dilewati++;
                continue;
            }

            $orderId = trim((string) ($row['order_id'] ?? $row['id'] ?? ''));
            if ($orderId === '') {
                Log::warning("Baris {$nomorBaris}: order_id kosong");
                $this->dilewati++;
                continue;
            }

            try {
                $data = $this->petakan($row, $orderId);
            } catch (\Throwable $e) {
                $this->gagal++;
                Log::error("Import Error baris {$nomorBaris} (Order ID: {$orderId}): " . $e->getMessage());
                continue;
            }

            $siap[$this->kunci($data['order_id'], $data['item_sku'], $data['item_name'])] = $data;
        }

        foreach (array_chunk($siap, self::UKURAN_KELOMPOK, true) as $kelompok) {
            $this->simpanKelompok($kelompok);
        }

        Log::info("Import Bimbashop selesai: {$this->berhasil} sukses, {$this->gagal} error, {$this->dilewati} skipped.");
    }

    /** Laporkan kolom yang tidak ada / kosong semua di file ini (untuk ditampilkan setelah import). */
    private function periksaKolom(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }
        $ada = [];
        foreach ($rows as $r) {
            foreach ($r as $k => $v) {
                if (! isset($ada[$k])) {
                    $ada[$k] = false;
                }
                if (! $ada[$k] && trim((string) $v) !== '') {
                    $ada[$k] = true;
                }
            }
        }
        foreach (self::KOLOM_PENTING as $k) {
            if (! array_key_exists($k, $ada)) {
                $this->kolomTidakAda[] = $k;
            } elseif (! $ada[$k]) {
                $this->kolomKosong[] = $k;
            }
        }
    }

    private function kunci($orderId, $sku, $nama): string
    {
        return $orderId . "\x1F" . $sku . "\x1F" . $nama;
    }

    /** Simpan satu kelompok: update baris yang sudah ada, insert sekaligus yang baru. */
    private function simpanKelompok(array $kelompok): void
    {
        $orderIds = array_values(array_unique(array_map(fn ($d) => $d['order_id'], $kelompok)));

        $ada = [];
        foreach (BimbashopOrder::query()->whereIn('order_id', $orderIds)->get(['id', 'order_id', 'item_sku', 'item_name']) as $e) {
            // bila sudah ada baris kembar, yang dipakai untuk update adalah id TERKECIL (yang asli)
            $k = $this->kunci((string) $e->order_id, trim((string) $e->item_sku), trim((string) $e->item_name));
            if (! isset($ada[$k]) || $e->id < $ada[$k]) {
                $ada[$k] = $e->id;
            }
        }

        $baru = [];
        $sekarang = now()->format('Y-m-d H:i:s');

        DB::transaction(function () use ($kelompok, $ada, &$baru, $sekarang) {
            foreach ($kelompok as $kunci => $data) {
                if (isset($ada[$kunci])) {
                    try {
                        // Jangan menimpa data lama dengan kosong: bila file baru tidak punya kolom tertentu
                        // (atau isinya kosong), isi lama di database dipertahankan.
                        $ubah = array_filter($data, fn ($v, $k) => $v !== null || $k === 'auto_cancelled_at', ARRAY_FILTER_USE_BOTH);
                        BimbashopOrder::query()->where('id', $ada[$kunci])->update($ubah + ['updated_at' => $sekarang]);
                        $this->berhasil++;
                    } catch (\Throwable $e) {
                        $this->gagal++;
                        Log::error("Import Error update (Order ID: {$data['order_id']}): " . $e->getMessage());
                    }
                } else {
                    $baru[] = $data + ['created_at' => $sekarang, 'updated_at' => $sekarang];
                }
            }

            if ($baru) {
                try {
                    BimbashopOrder::query()->insert($baru);
                    $this->berhasil += count($baru);
                } catch (\Throwable $e) {
                    // Insert massal gagal: coba satu per satu supaya hanya baris bermasalah yang dilewati
                    Log::warning('Insert massal Bimbashop gagal, mencoba satu per satu: ' . $e->getMessage());
                    foreach ($baru as $b) {
                        try {
                            BimbashopOrder::query()->insert($b);
                            $this->berhasil++;
                        } catch (\Throwable $e2) {
                            $this->gagal++;
                            Log::error("Import Error insert (Order ID: {$b['order_id']}): " . $e2->getMessage());
                        }
                    }
                }
            }
        });

        // Dua proses import yang berjalan bersamaan bisa sama-sama menganggap baris itu belum ada lalu sama-sama
        // menyimpannya. Setelah commit, buang baris kembar (order + SKU + nama item sama), sisakan id terkecil.
        $this->hapusKembar($orderIds);
    }

    /** @param array<int,string> $orderIds */
    private function hapusKembar(array $orderIds): void
    {
        try {
            $lihat = [];
            $buang = [];
            foreach (BimbashopOrder::query()->whereIn('order_id', $orderIds)->orderBy('id')->get(['id', 'order_id', 'item_sku', 'item_name']) as $e) {
                $k = $this->kunci((string) $e->order_id, trim((string) $e->item_sku), trim((string) $e->item_name));
                if (isset($lihat[$k])) {
                    $buang[] = $e->id;
                } else {
                    $lihat[$k] = true;
                }
            }
            foreach (array_chunk($buang, 500) as $c) {
                BimbashopOrder::query()->whereIn('id', $c)->delete();
            }
            if ($buang) {
                Log::warning('Import Bimbashop: ' . count($buang) . ' baris kembar dibuang (id ' . implode(',', array_slice($buang, 0, 20)) . ').');
            }
        } catch (\Throwable $e) {
            Log::error('Import Bimbashop: gagal membuang baris kembar: ' . $e->getMessage());
        }
    }

    /** Petakan satu baris file ke kolom tabel. */
    private function petakan($row, string $orderId): array
    {
        return [
            'order_id'            => $orderId,
            'order_date'          => !empty($row['order_date'])
                                        ? Carbon::parse($row['order_date'])->format('Y-m-d H:i:s')
                                        : now()->format('Y-m-d H:i:s'),

            'status'              => $row['status'] ?? 'pending',
            'auto_cancelled_at'   => null, // file Shop = sumber kebenaran; sync Casdana yang menilai ulang
            'order_total'         => (float) ($row['order_total'] ?? 0),
            'ship_total'          => (float) ($row['ship_total'] ?? 0),
            'discount_total'      => (float) ($row['discount_total'] ?? 0),
            'refunded_total'      => (float) ($row['refunded_total'] ?? 0),
            'payment_method'      => $row['payment_method'] ?? null,
            'order_weight'        => $row['order_weight'] ?? null,

            'item_sku'            => trim((string) ($row['item_sku'] ?? '')),
            'item_name'           => trim((string) ($row['item_name'] ?? '')),
            'item_price'          => (float) ($row['item_price'] ?? 0),
            'item_qty'            => (int) ($row['item_qty'] ?? 1),

            'billing_first_name'  => $row['billing_first_name'] ?? $row['bill_first_name'] ?? null,
            'billing_last_name'   => $row['billing_last_name'] ?? $row['bill_last_name'] ?? null,
            'billing_company'     => $row['billing_company'] ?? null,

            'shipping_first_name' => $row['shipping_first_name'] ?? $row['ship_first_name'] ?? null,
            'shipping_last_name'  => $row['shipping_last_name'] ?? $row['ship_last_name'] ?? null,
            'shipping_address_1'  => $row['shipping_address_1'] ?? null,
            'shipping_address_2'  => $row['shipping_address_2'] ?? null,
            'shipping_company'    => $row['shipping_company'] ?? null,
            'shipping_city'       => $row['shipping_city'] ?? null,
            'shipping_state'      => $row['shipping_state'] ?? $row['shipping_state_code'] ?? null,
            'shipping_state_code' => $row['shipping_state_code'] ?? null,
            'shipping_method'     => $row['shipping_method'] ?? null,
            'bank'                => $row['bank'] ?? null,
            'customer_roles'      => $row['customer_roles'] ?? null,
            'dokan_vendor_name'   => $row['dokan_vendor_name'] ?? null,
            'shipping_postcode'   => $row['shipping_postcode'] ?? null,
            'shipping_country'    => $row['shipping_country'] ?? null,
            'shipping_phone'      => $row['shipping_phone'] ?? null,

            'billing_address_1'   => $row['billing_address_1'] ?? null,
            'billing_address_2'   => $row['billing_address_2'] ?? null,
            'billing_city'        => $row['billing_city'] ?? null,
            'billing_state'       => $row['billing_state'] ?? null,
            'billing_postcode'    => $row['billing_postcode'] ?? null,
            'billing_country'     => $row['billing_country'] ?? null,
            'billing_phone'       => $row['billing_phone'] ?? null,
            'billing_email'       => $row['billing_email'] ?? null,

            'partial_pay_wallet_id' => $row['partial_pay_wallet_id'] ?? $row['partial_pay_through_wallet_id'] ?? null,
        ];
    }
}
