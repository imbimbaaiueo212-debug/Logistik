<?php

namespace App\Modules\Import\Imports;

use App\Modules\Import\Models\CasdanaTransaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Import transaksi Casdana. Kolom dibaca dari JUDUL kolom di Excel (urutan bebas). Kunci = invoice_number (sudah ada -> diperbarui, belum -> dibuat).
 *
 * Bekerja per kelompok 300 baris: satu query untuk mencari invoice yang sudah ada, lalu baris baru
 * di-insert sekaligus. Jauh lebih ringan daripada updateOrCreate per baris.
 */
class CasdanaImport implements ToCollection
{
    private const UKURAN_KELOMPOK = 300;

    /** Judul kolom (huruf kecil, tanpa spasi/simbol) => nama kolom database. Urutan kolom di Excel bebas. */
    private const JUDUL = [
        'invoicenumber'  => 'invoice_number',
        'invoice'        => 'invoice_number',
        'merchant'       => 'merchant',
        'customer'       => 'customer',
        'status'         => 'status',
        'paymentdate'    => 'payment_date',
        'paymentchannel' => 'payment_channel',
        'paymentcode'    => 'payment_code',
        'amountidr'      => 'amount',
        'amount'         => 'amount',
    ];

    /** Kolom yang wajib ada di file; tanpa ini file ditolak (bukan dipaksa masuk bergeser). */
    private const WAJIB = ['invoice_number', 'customer', 'payment_date', 'amount'];

    public int $created = 0;
    public int $updated = 0;

    public function collection(Collection $rows)
    {
        $rows = $rows->values();

        // 1. Cari baris judul kolom (yang memuat "Invoice Number") di 30 baris pertama
        $barisJudul = null;
        $peta = [];
        foreach ($rows->take(30) as $i => $row) {
            $tmp = [];
            foreach ($row->toArray() as $idx => $sel) {
                $kunci = preg_replace('/[^a-z]/', '', strtolower((string) $sel));
                if ($kunci !== '' && isset(self::JUDUL[$kunci]) && ! isset($tmp[self::JUDUL[$kunci]])) {
                    $tmp[self::JUDUL[$kunci]] = $idx;
                }
            }
            if (isset($tmp['invoice_number'])) {
                $barisJudul = $i;
                $peta = $tmp;
                break;
            }
        }

        if ($barisJudul === null) {
            throw new \RuntimeException('Baris judul kolom tidak ditemukan (harus ada kolom "Invoice Number"). File tidak diimpor.');
        }
        $kurang = array_values(array_diff(self::WAJIB, array_keys($peta)));
        if ($kurang) {
            throw new \RuntimeException('Kolom wajib tidak ada di file: ' . implode(', ', $kurang) . '. File tidak diimpor.');
        }

        // 2. Merchant: dari kolom Merchant bila ada, kalau tidak dari judul laporan (baris di atas judul kolom), kalau tidak "bimbashop"
        $merchantLaporan = null;
        if (! isset($peta['merchant'])) {
            foreach ($rows->take($barisJudul) as $row) {
                $sel = array_values(array_filter($row->toArray(), fn ($x) => $x !== null && trim((string) $x) !== ''));
                if (count($sel) === 1 && ! preg_match('/payment|export|range|received/i', (string) $sel[0])) {
                    $merchantLaporan = trim((string) $sel[0]);
                }
            }
            $merchantLaporan = $merchantLaporan ?: 'bimbashop';
        }

        $ambil = fn (array $row, string $kolom) => isset($peta[$kolom]) ? ($row[$peta[$kolom]] ?? null) : null;

        $siap = []; // [invoice => data]; invoice kembar dalam satu file: yang terakhir menang

        foreach ($rows->slice($barisJudul + 1) as $row) {
            $row = $row->toArray();

            if (empty(array_filter($row, fn ($x) => $x !== null && $x !== ''))) {
                continue;
            }

            $invoice = trim((string) $ambil($row, 'invoice_number'));

            // Skip baris Total / tanpa nomor invoice
            if ($invoice === '' || stripos($invoice, 'total') !== false) {
                continue;
            }

            $data = [
                'invoice_number'  => $invoice,
                'merchant'        => isset($peta['merchant']) ? trim((string) $ambil($row, 'merchant')) : $merchantLaporan,
                'customer'        => trim((string) $ambil($row, 'customer')),
                'status'          => isset($peta['status']) ? strtoupper(trim((string) $ambil($row, 'status'))) : 'SETTLED',
                'payment_date'    => $this->parseDate($ambil($row, 'payment_date')),
                'payment_channel' => isset($peta['payment_channel']) ? $ambil($row, 'payment_channel') : null,
                'amount'          => $this->cleanAmount($ambil($row, 'amount')),
                'raw_data'        => json_encode($row),
            ];
            // Kode pembayaran hanya diisi bila file memuatnya; bila tidak, data lama tidak ditimpa
            if (isset($peta['payment_code'])) {
                $data['payment_code'] = $ambil($row, 'payment_code');
            }

            $siap[$invoice] = $data;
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
                    $baru[] = $data + ['payment_code' => null, 'created_at' => $sekarang, 'updated_at' => $sekarang];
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
            if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
                // angka serial tanggal Excel
                return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value))->format('Y-m-d H:i:s');
            }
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
