<?php

namespace App\Modules\Import\Imports;

use App\Modules\Import\Models\CasdanaTransaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Import transaksi Casdana. Kunci = invoice_number (sudah ada -> diperbarui, belum -> dibuat).
 *
 * Bekerja per kelompok 300 baris: satu query untuk mencari invoice yang sudah ada, lalu baris baru
 * di-insert sekaligus. Jauh lebih ringan daripada updateOrCreate per baris.
 */
class CasdanaImport implements ToCollection, WithStartRow
{
    private const UKURAN_KELOMPOK = 300;

    public int $created = 0;
    public int $updated = 0;

    public function startRow(): int
    {
        return 8;
    }

    public function collection(Collection $rows)
    {
        $siap = []; // [invoice => data]; invoice kembar dalam satu file: yang terakhir menang

        foreach ($rows as $row) {
            $row = $row->toArray();

            // Skip baris kosong
            if (empty(array_filter($row, fn ($x) => $x !== null && $x !== ''))) {
                continue;
            }

            $invoice  = trim((string) ($row[1] ?? ''));
            $merchant = trim((string) ($row[2] ?? ''));

            // Skip baris Total
            if (stripos($invoice, 'total') !== false ||
                stripos($merchant, 'total') !== false ||
                stripos((string) ($row[0] ?? ''), 'total') !== false) {
                continue;
            }

            // Skip baris tanpa nomor invoice
            if ($invoice === '') {
                continue;
            }

            $siap[$invoice] = [
                'invoice_number'  => $invoice,
                'merchant'        => $merchant,
                'customer'        => $row[3] ?? null,
                'status'          => strtoupper((string) ($row[4] ?? 'PENDING')),
                'payment_date'    => $this->parseDate($row[5] ?? null),
                'payment_channel' => $row[6] ?? null,
                'payment_code'    => $row[7] ?? null,
                'amount'          => $this->cleanAmount($row[8] ?? 0),
                'raw_data'        => json_encode($row),
            ];
        }

        foreach (array_chunk($siap, self::UKURAN_KELOMPOK, true) as $kelompok) {
            $this->simpanKelompok($kelompok);
        }

        Log::info("Import Casdana kelompok selesai: {$this->created} baru, {$this->updated} diperbarui.");
    }

    private function simpanKelompok(array $kelompok): void
    {
        $ada = CasdanaTransaction::query()
            ->whereIn('invoice_number', array_keys($kelompok))
            ->pluck('id', 'invoice_number')
            ->all();

        $sekarang = now()->format('Y-m-d H:i:s');
        $baru = [];

        DB::transaction(function () use ($kelompok, $ada, $sekarang, &$baru) {
            foreach ($kelompok as $invoice => $data) {
                if (isset($ada[$invoice])) {
                    try {
                        CasdanaTransaction::query()->where('id', $ada[$invoice])->update($data + ['updated_at' => $sekarang]);
                        $this->updated++;
                    } catch (\Throwable $e) {
                        Log::error("Import Casdana gagal update {$invoice}: " . $e->getMessage());
                    }
                } else {
                    $baru[] = $data + ['created_at' => $sekarang, 'updated_at' => $sekarang];
                }
            }

            if ($baru) {
                try {
                    CasdanaTransaction::query()->insert($baru);
                    $this->created += count($baru);
                } catch (\Throwable $e) {
                    // Insert massal gagal: coba satu per satu supaya hanya baris bermasalah yang dilewati
                    Log::warning('Insert massal Casdana gagal, mencoba satu per satu: ' . $e->getMessage());
                    foreach ($baru as $b) {
                        try {
                            CasdanaTransaction::query()->insert($b);
                            $this->created++;
                        } catch (\Throwable $e2) {
                            Log::error("Import Casdana gagal insert {$b['invoice_number']}: " . $e2->getMessage());
                        }
                    }
                }
            }
        });
    }

    private function parseDate($value)
    {
        if (empty($value)) return null;
        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return null;
        }
    }

    private function cleanAmount($value)
    {
        if (empty($value)) return 0;
        return (float) preg_replace('/[^0-9.-]+/', '', (string) $value);
    }
}
