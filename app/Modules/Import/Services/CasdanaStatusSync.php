<?php

namespace App\Modules\Import\Services;

use App\Modules\Import\Models\CasdanaTransaction;
use Illuminate\Support\Facades\Log;

/**
 * Sinkron status setelah import biMBA Shop / Kasdana.
 *
 * PERUBAHAN ATURAN: program TIDAK LAGI mengubah status order di biMBA Shop (tidak menaikkan on-hold menjadi
 * processing, tidak membatalkan otomatis, tidak menghidupkan kembali yang batal) dan tidak mengubah status Kasdana.
 * Status Shop dan status Kasdana disimpan apa adanya dari file import. Yang dihitung hanya "status sync"
 * di tabel Jakarta/Logistik (lihat StatusSync dan PerbaruiStatusHeader).
 *
 * Pencocokan: Kasdana invoice_number "ID877596" == biMBA Shop order_id "877596"
 * (prefix "ID" dibuang, cocok persis -- tidak memakai LIKE supaya 877596 tidak ikut mencocokkan 1877596).
 *
 * Nama kelas dan method lama dipertahankan agar pemanggilnya (import, sinkron bertahap, perintah artisan) tetap jalan.
 */
class CasdanaStatusSync
{
    /** Status Kasdana yang dianggap sudah dibayar. */
    public const PAID_STATUSES = ['SUCCESS', 'SETTLED'];

    public static function normalizeInvoice($invoice): string
    {
        $v = strtoupper(trim((string) $invoice));

        return preg_replace('/^ID/', '', $v);
    }

    /** Semua invoice Kasdana yang sudah sukses, dinormalkan (tanpa prefix ID), terurut tetap. */
    public function idDibayar(): \Illuminate\Support\Collection
    {
        return CasdanaTransaction::query()
            ->whereIn('status', self::PAID_STATUSES)
            ->pluck('invoice_number')
            ->map(fn ($inv) => self::normalizeInvoice($inv))
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * Dulu: menaikkan order Shop on-hold menjadi processing. Sekarang TIDAK mengubah apa pun (selalu 0).
     * Dipertahankan hanya agar langkah "status" pada sinkron bertahap tetap berjalan tanpa perubahan tampilan.
     *
     * @param array<int,string> $ids
     */
    public function naikkan(array $ids): int
    {
        return 0;
    }

    /** Dulu: membatalkan order on-hold gateway > 24 jam. Sekarang TIDAK mengubah apa pun (selalu 0). */
    public function batalkanBelumBayar(): int
    {
        return 0;
    }

    /** Hitung ulang status sync di tabel Jakarta/Logistik dari data Shop + Kasdana apa adanya. */
    public function sync(): array
    {
        $paidIds = $this->idDibayar();

        $header = 0;
        try {
            foreach (app(PerbaruiStatusHeader::class)->perbarui() as $t) {
                $header += $t['status_diubah'];
            }
        } catch (\Throwable $e) {
            Log::error('PerbaruiStatusHeader gagal: ' . $e->getMessage());
        }

        Log::info('CasdanaStatusSync: ' . $paidIds->count() . " Kasdana sukses, {$header} baris status sync diperbarui (status Shop/Kasdana tidak diubah)");

        return ['casdana_sukses' => $paidIds->count(), 'order_diubah' => 0, 'order_dibatalkan' => 0, 'header_diperbarui' => $header];
    }
}
