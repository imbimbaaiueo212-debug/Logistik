<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dua langkah: admin mengubah status sync (draft, belum masuk rekap), lalu menyetujuinya (baru masuk rekap).
 * Persetujuan yang sudah ada sebelum migration ini dianggap sudah disetujui.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('status_sync_persetujuan')) {
            return;
        }
        if (! Schema::hasColumn('status_sync_persetujuan', 'disetujui_pada')) {
            Schema::table('status_sync_persetujuan', function (Blueprint $table) {
                $table->timestamp('disetujui_pada')->nullable();
                $table->string('disetujui_oleh', 150)->nullable();
            });
            DB::table('status_sync_persetujuan')->whereNull('disetujui_pada')->update([
                'disetujui_pada' => DB::raw('COALESCE(updated_at, created_at, NOW())'),
                'disetujui_oleh' => DB::raw('oleh_nama'),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('status_sync_persetujuan') && Schema::hasColumn('status_sync_persetujuan', 'disetujui_pada')) {
            Schema::table('status_sync_persetujuan', function (Blueprint $table) {
                $table->dropColumn(['disetujui_pada', 'disetujui_oleh']);
            });
        }
    }
};
