<?php

namespace App\Modules\Order\Services;

use App\Modules\Order\Http\Controllers\JakartaAktifController;
use App\Modules\Order\Http\Controllers\JakartaPasifController;
use App\Modules\Order\Http\Controllers\LogistikAktifController;
use App\Modules\Order\Http\Controllers\LogistikPasifController;
use App\Modules\Order\Support\RumahJakarta;

/**
 * Menjalankan SATU batch sync (maks. 50 order) dan mengembalikan hasilnya sebagai array.
 * Dipakai bersama oleh tombol lama (AJAX) dan proses latar belakang, sehingga hasilnya identik.
 * Gagal = melempar exception.
 */
class SyncBatchRunner
{
    public const LIMIT = 50;

    public function jakarta(string $langkah, $setelah = null): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        if ($langkah === 'mulai') {
            // Rapikan data lama: wallet -> DEPOSIT, other -> LICENSI (sebelumnya MANUAL)
            foreach (array_map(fn ($r) => RumahJakarta::header($r), RumahJakarta::SEMUA) as $kelas) {
                try {
                    $kelas::where('status_pembayaran', 'MANUAL')->whereRaw("LOWER(TRIM(jenis_bank)) = 'wallet'")->update(['status_pembayaran' => 'DEPOSIT']);
                    $kelas::where('status_pembayaran', 'MANUAL')->whereRaw("LOWER(TRIM(jenis_bank)) = 'other'")->update(['status_pembayaran' => 'LICENSI']);
                } catch (\Throwable $e) {
                    \Log::warning('Backfill status bayar gagal: ' . $e->getMessage());
                }
            }

            return ['ok' => true, 'selesai' => true];
        }

        if ($langkah === 'jkt' || $langkah === 'pasif') {
            $kontroler = $langkah === 'jkt' ? app(JakartaAktifController::class) : app(JakartaPasifController::class);
            $kontroler->batasSync = ['setelah' => $setelah, 'limit' => self::LIMIT];

            $langkah === 'jkt' ? $kontroler->syncJktFromBimbashop() : $kontroler->syncJktPasifFromBimbashop();
            $this->bersihkanSesi();

            return ['ok' => true] + $kontroler->hasilBatch;
        }

        if ($langkah === 'puw') {
            app(\App\Modules\Kalender\Http\Controllers\KalenderPuwController::class)->syncKeJakartaAktif();
            $pesan = $this->ambilPesanSesi();
            $this->bersihkanSesi();

            return ['ok' => true, 'selesai' => true, 'pesan' => $pesan ?: 'Selesai.'];
        }

        throw new \InvalidArgumentException('Langkah tidak dikenal.');
    }

    public function logistik(string $langkah, $setelah = null): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        if (! in_array($langkah, ['aktif', 'pasif'], true)) {
            throw new \InvalidArgumentException('Langkah tidak dikenal.');
        }

        $kontroler = $langkah === 'aktif' ? app(LogistikAktifController::class) : app(LogistikPasifController::class);
        $kontroler->batasSync = ['setelah' => $setelah, 'limit' => self::LIMIT];
        $kontroler->syncLgFromBimbashop();
        $this->bersihkanSesi();

        return ['ok' => true] + $kontroler->hasilBatch;
    }

    private function ambilPesanSesi(): ?string
    {
        try {
            return session('success');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function bersihkanSesi(): void
    {
        try {
            session()->forget(['success', 'error']);
        } catch (\Throwable $e) {
            // di perintah terjadwal tidak ada sesi; abaikan
        }
    }
}
