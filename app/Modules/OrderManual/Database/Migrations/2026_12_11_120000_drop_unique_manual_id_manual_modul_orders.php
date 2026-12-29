<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu memo (manual_id) berisi banyak baris item, jadi manual_id TIDAK boleh unik.
 * Menghapus index unik lama dan menggantinya dengan index biasa.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('manual_modul_orders') || ! Schema::hasColumn('manual_modul_orders', 'manual_id')) {
            return;
        }

        $ada = fn (string $nama) => ! empty(DB::select("SHOW INDEX FROM `manual_modul_orders` WHERE Key_name = ?", [$nama]));

        if ($ada('manual_modul_orders_manual_id_unique')) {
            DB::statement('ALTER TABLE `manual_modul_orders` DROP INDEX `manual_modul_orders_manual_id_unique`');
        }

        // pastikan masih ada index biasa untuk pencarian
        $adaIndex = ! empty(DB::select("SHOW INDEX FROM `manual_modul_orders` WHERE Column_name = 'manual_id'"));
        if (! $adaIndex) {
            DB::statement('ALTER TABLE `manual_modul_orders` ADD INDEX `manual_modul_orders_manual_id_index` (`manual_id`)');
        }
    }

    public function down(): void
    {
        // tidak dikembalikan menjadi unik (akan gagal bila sudah ada memo multi-item)
    }
};
