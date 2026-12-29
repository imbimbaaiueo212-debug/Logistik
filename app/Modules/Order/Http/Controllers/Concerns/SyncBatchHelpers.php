<?php

namespace App\Modules\Order\Http\Controllers\Concerns;

use App\Modules\Import\Models\CasdanaTransaction;
use App\Modules\Import\Services\CasdanaStatusSync;

/**
 * Sync order dari biMBA Shop dalam BATCH kecil, supaya tidak kena Request Timeout
 * walau tabel Shop sudah jutaan baris.
 *
 * - $batasSync = null          -> perilaku lama (semua order sekaligus)
 * - $batasSync = [setelah, limit] -> hanya `limit` order_id berikutnya setelah order_id `setelah`
 * Hasil tiap batch ada di $hasilBatch (dibaca oleh PenjualanController::syncJakartaBatch).
 */
trait SyncBatchHelpers
{
    public ?array $batasSync = null;

    public array $hasilBatch = [];

    protected ?string $batchTerakhir = null;

    protected bool $batchSelesai = true;

    protected $casdanaBatch = null;

    /** Ambil order (dikelompokkan per order_id) dari query Shop; terbatas satu batch bila $batasSync diisi. */
    protected function ambilBatchOrder($q)
    {
        if ($this->batasSync === null) {
            return $q->get()->groupBy('order_id');
        }

        $limit = max(1, (int) ($this->batasSync['limit'] ?? 50));
        $after = $this->batasSync['setelah'] ?? null;

        $ids = (clone $q)
            ->when($after !== null && $after !== '', fn ($x) => $x->where('order_id', '>', $after))
            ->select('order_id')
            ->distinct()
            ->orderBy('order_id')
            ->limit($limit + 1)
            ->pluck('order_id')
            ->map(fn ($v) => (string) $v)
            ->all();

        $this->batchSelesai  = count($ids) <= $limit;
        $ids                 = array_slice($ids, 0, $limit);
        $this->batchTerakhir = $ids ? end($ids) : $after;

        if (! $ids) {
            return collect();
        }

        return $q->whereIn('order_id', $ids)->get()->groupBy('order_id');
    }

    /** Muat transaksi Casdana untuk SEMUA order dalam batch dengan satu query (bukan satu query per order). */
    protected function muatCasdanaBatch(array $orderIds): void
    {
        if ($this->batasSync === null || ! $orderIds) {
            $this->casdanaBatch = null;

            return;
        }

        $this->casdanaBatch = CasdanaTransaction::where(function ($q) use ($orderIds) {
            foreach ($orderIds as $id) {
                $q->orWhere('invoice_number', 'like', '%' . $id . '%');
            }
        })->get(['*']);
    }

    /**
     * Transaksi Casdana untuk order ini. Kandidat dicari seperti dulu (invoice_number memuat order_id),
     * tetapi yang dipilih: (1) invoice yang PERSIS sama dengan order_id (tanpa prefix "ID"), supaya order 877596
     * tidak tertukar dengan 1877596; (2) yang sudah SUCCESS/SETTLED, supaya percobaan bayar gagal/kedaluwarsa
     * yang lebih baru tidak menimpa pembayaran yang sudah sukses; (3) yang terbaru.
     */
    protected function cariCasdana($orderId)
    {
        $id = trim((string) $orderId);

        if ($this->casdanaBatch === null) {
            $kandidat = CasdanaTransaction::where(function ($q) use ($id) {
                $q->where('invoice_number', 'like', "%{$id}%")
                  ->orWhere('invoice_number', $id);
            })->get();
        } else {
            $needle = mb_strtolower($id);
            $kandidat = $this->casdanaBatch
                ->filter(fn ($c) => str_contains(mb_strtolower((string) $c->invoice_number), $needle));
        }

        $rank = function ($c) use ($id) {
            $persis = CasdanaStatusSync::normalizeInvoice($c->invoice_number) === $id ? 0 : 1;
            $bayar  = in_array(strtoupper(trim((string) $c->status)), CasdanaStatusSync::PAID_STATUSES, true) ? 0 : 1;

            return [$persis, $bayar, -((int) $c->id)];
        };

        return $kandidat->sort(fn ($a, $b) => $rank($a) <=> $rank($b))->first();
    }
}
