<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin memilih status sync tujuan saat menyetujui: proses (Processing) atau selesai (Completed).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('status_sync_persetujuan') && ! Schema::hasColumn('status_sync_persetujuan', 'status_tujuan')) {
            Schema::table('status_sync_persetujuan', function (Blueprint $table) {
                $table->string('status_tujuan', 20)->default('proses')->after('order_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('status_sync_persetujuan') && Schema::hasColumn('status_sync_persetujuan', 'status_tujuan')) {
            Schema::table('status_sync_persetujuan', function (Blueprint $table) {
                $table->dropColumn('status_tujuan');
            });
        }
    }
};
