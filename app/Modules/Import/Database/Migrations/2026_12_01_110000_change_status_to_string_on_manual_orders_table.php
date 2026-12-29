<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom manual_orders.status awalnya ENUM('Pending','Diproses','Selesai','Batal'),
 * padahal kode memakai pending / processing / completed. Akibatnya sinkron gagal:
 * "Data truncated for column 'status'". Diubah menjadi VARCHAR agar semua nilai bisa disimpan.
 * Nilai lama (Pending, Diproses, Selesai, Batal) tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('manual_orders') || ! Schema::hasColumn('manual_orders', 'status')) {
            return;
        }

        DB::statement("ALTER TABLE `manual_orders` MODIFY `status` VARCHAR(30) NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        // sengaja kosong: mengembalikan ke ENUM akan memotong nilai 'completed' / 'processing'
    }
};
