<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Jaring pengaman terakhir: No PL tidak boleh kembar di Rekap Aktual Modul dan Sertifikat.
 * Dilewati (tanpa error) bila tabel belum ada, indeks sudah ada, atau data lama sudah memuat PL kembar.
 */
return new class extends Migration
{
    private array $tabel = [
        'manual_modul_realisasis'      => 'uq_manual_modul_no_pl',
        'manual_sertifikat_realisasis' => 'uq_manual_sertifikat_no_pl',
    ];

    public function up(): void
    {
        foreach ($this->tabel as $nama => $indeks) {
            if (! Schema::hasTable($nama) || ! Schema::hasColumn($nama, 'no_pl')) {
                continue;
            }
            if (collect(DB::select("SHOW INDEX FROM `{$nama}` WHERE Key_name = ?", [$indeks]))->isNotEmpty()) {
                continue;
            }
            $kembar = DB::table($nama)->select('no_pl')->whereNotNull('no_pl')->groupBy('no_pl')->havingRaw('COUNT(*) > 1')->count();
            if ($kembar > 0) {
                Log::warning("Indeks unik no_pl pada {$nama} dilewati: ada {$kembar} No PL kembar. Rapikan dulu datanya.");
                continue;
            }
            DB::statement("ALTER TABLE `{$nama}` ADD UNIQUE `{$indeks}` (`no_pl`)");
        }
    }

    public function down(): void
    {
        foreach ($this->tabel as $nama => $indeks) {
            if (Schema::hasTable($nama) && collect(DB::select("SHOW INDEX FROM `{$nama}` WHERE Key_name = ?", [$indeks]))->isNotEmpty()) {
                DB::statement("ALTER TABLE `{$nama}` DROP INDEX `{$indeks}`");
            }
        }
    }
};
