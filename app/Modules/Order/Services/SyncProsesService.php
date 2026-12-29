<?php

namespace App\Modules\Order\Services;

use App\Modules\Order\Models\SyncProses;
use App\Modules\Order\Support\SyncAlur;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sync Data di latar belakang. Tiap "langkah" = satu batch (maks. 50 order) lewat SyncBatchRunner.
 * Progres disimpan di tabel sync_proses sehingga bisa dilanjutkan oleh cron, oleh halaman yang sedang terbuka,
 * atau setelah error. Kunci (kunci_sampai) mencegah dua pekerja memproses proses yang sama bersamaan.
 */
class SyncProsesService
{
    public const MAKS_GAGAL      = 3;     // gagal beruntun sebelum berhenti menunggu "Lanjutkan"
    public const KUNCI_DETIK     = 300;   // satu batch tidak boleh lebih lama dari ini; lewat = dianggap macet
    public const CRON_AKTIF_DTK  = 150;   // cron dianggap hidup bila terakhir jalan kurang dari ini

    public function __construct(private SyncBatchRunner $runner)
    {
    }

    // ---------- siklus hidup ----------

    /** Mulai proses baru; bila jenis yang sama masih berjalan/menunggu, kembalikan yang itu (tidak dobel). */
    public function mulai(string $jenis, ?int $userId = null, ?string $userNama = null): SyncProses
    {
        abort_unless(SyncAlur::valid($jenis), 404);

        $ada = SyncProses::where('jenis', $jenis)->whereIn('status', SyncProses::AKTIF)->latest('id')->first();
        if ($ada) {
            return $ada;
        }

        return SyncProses::create([
            'jenis'          => $jenis,
            'status'         => 'jalan',
            'keadaan'        => SyncAlur::keadaanBaru($jenis),
            'gagal_berturut' => 0,
            'user_id'        => $userId,
            'user_nama'      => $userNama,
            'mulai_at'       => now(),
            'heartbeat_at'   => now(),
        ]);
    }

    public function lanjutkan(SyncProses $p): SyncProses
    {
        if ($p->status === 'gagal') {
            $p->update(['status' => 'jalan', 'gagal_berturut' => 0, 'pesan' => null, 'kunci_sampai' => null]);
        }

        return $p;
    }

    public function batal(SyncProses $p): SyncProses
    {
        if (in_array($p->status, SyncProses::AKTIF, true)) {
            $p->update(['status' => 'batal', 'selesai_at' => now(), 'kunci_sampai' => null, 'pesan' => 'Dibatalkan. Data yang sudah masuk tetap tersimpan.']);
        }

        return $p;
    }

    /** Proses yang masih perlu dikerjakan / ditampilkan. */
    public function aktif()
    {
        return SyncProses::whereIn('status', SyncProses::AKTIF)->orderBy('id')->get();
    }

    // ---------- pekerjaan ----------

    /** Rebut kunci secara atomik; false bila sedang dikerjakan pihak lain. */
    private function rebut(SyncProses $p): bool
    {
        $n = SyncProses::where('id', $p->id)->where('status', 'jalan')
            ->where(fn ($q) => $q->whereNull('kunci_sampai')->orWhere('kunci_sampai', '<', now()))
            ->update(['kunci_sampai' => now()->addSeconds(self::KUNCI_DETIK)]);

        return $n === 1;
    }

    /**
     * Kerjakan SATU batch. Mengembalikan true bila ada yang dikerjakan.
     * Aman dipanggil kapan saja dan oleh siapa saja (cron atau halaman).
     */
    public function langkah(SyncProses $p): bool
    {
        if (! $this->rebut($p)) {
            return false;
        }

        $p->refresh();
        $k = $p->keadaan ?: SyncAlur::keadaanBaru($p->jenis);

        // Beberapa controller mencatat Auth::id() sebagai created_by: pakai pengguna yang menekan tombol.
        if ($p->user_id && ! Auth::check()) {
            try {
                Auth::loginUsingId($p->user_id);
            } catch (\Throwable $e) {
                // tanpa pengguna pun tetap jalan
            }
        }

        try {
            $hasil = $p->jenis === 'jakarta'
                ? $this->runner->jakarta($k['langkah'], $k['setelah'] ?? null)
                : $this->runner->logistik($k['langkah'], $k['setelah'] ?? null);

            $k = SyncAlur::terapkan($p->jenis, $k, $hasil);
            $data = ['keadaan' => $k, 'gagal_berturut' => 0, 'pesan' => null, 'heartbeat_at' => now(), 'kunci_sampai' => null];

            if ($k['langkah'] === 'selesai') {
                $data += ['status' => 'selesai', 'selesai_at' => now()];
            }
            $p->update($data);
        } catch (\Throwable $e) {
            \Log::error("Sync latar belakang #{$p->id} ({$p->jenis}/{$k['langkah']}) gagal: " . $e->getMessage());
            $gagal = (int) $p->gagal_berturut + 1;
            $p->update([
                'gagal_berturut' => $gagal,
                'pesan'          => 'Batch gagal: ' . mb_substr($e->getMessage(), 0, 300),
                'status'         => $gagal >= self::MAKS_GAGAL ? 'gagal' : 'jalan',
                'heartbeat_at'   => now(),
                'kunci_sampai'   => null,
            ]);
        }

        return true;
    }

    /** Dipanggil perintah terjadwal: kerjakan semua proses aktif sampai waktu habis (detik). */
    public function jalankanSampai(int $detik): int
    {
        $batas = microtime(true) + $detik;
        $dikerjakan = 0;

        do {
            $kerja = false;
            foreach ($this->aktif()->where('status', 'jalan') as $p) {
                if (microtime(true) >= $batas) {
                    break 2;
                }
                if ($this->langkah($p)) {
                    $kerja = true;
                    $dikerjakan++;
                }
            }
        } while ($kerja && microtime(true) < $batas);

        return $dikerjakan;
    }

    // ---------- tanda cron hidup ----------

    public function catatCron(): void
    {
        try {
            Cache::store('file')->put('sync_cron_terakhir', time(), 3600);
        } catch (\Throwable $e) {
        }
    }

    public function cronHidup(): bool
    {
        try {
            $t = (int) Cache::store('file')->get('sync_cron_terakhir', 0);
        } catch (\Throwable $e) {
            return false;
        }

        return $t > 0 && (time() - $t) < self::CRON_AKTIF_DTK;
    }

    // ---------- tampilan ----------

    public function ringkas(SyncProses $p): array
    {
        $k = $p->keadaan ?: [];
        $masuk = 0; $cek = 0; $err = 0;
        foreach (['jkt', 'pasif', 'aktif'] as $f) {
            if (isset($k[$f])) {
                $masuk += (int) ($k[$f]['masuk'] ?? 0);
                $cek   += (int) ($k[$f]['total'] ?? 0);
                $err   += (int) ($k[$f]['error'] ?? 0);
            }
        }
        $nama = [
            'mulai' => 'Menyiapkan', 'jkt' => 'JKT', 'pasif' => $p->jenis === 'jakarta' ? 'JKTP / DLC / EBT / INV / BSS' : 'Vendor Pasif',
            'aktif' => 'Vendor Aktif', 'puw' => 'Kalender PUW', 'selesai' => 'Selesai',
        ];

        return [
            'id'        => $p->id,
            'jenis'     => $p->jenis,
            'label'     => SyncAlur::label($p->jenis),
            'status'    => $p->status,
            'langkah'   => $nama[$k['langkah'] ?? 'mulai'] ?? ($k['langkah'] ?? ''),
            'batch'     => (int) ($k['batch'] ?? 0),
            'persen'    => $p->status === 'selesai' ? 100 : SyncAlur::persen($p->jenis, $k ?: SyncAlur::keadaanBaru($p->jenis)),
            'dicek'     => $cek,
            'masuk'     => $masuk,
            'error'     => $err,
            'puw'       => $k['puw'] ?? '',
            'pesan'     => $p->pesan,
            'oleh'      => $p->user_nama,
            'mulai'     => optional($p->mulai_at)->format('d/m/Y H:i'),
            'selesai'   => optional($p->selesai_at)->format('d/m/Y H:i'),
            'detik_sejak_kerja' => $p->heartbeat_at ? now()->diffInSeconds($p->heartbeat_at) : null,
        ];
    }
}
