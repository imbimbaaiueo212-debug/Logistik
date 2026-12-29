<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Draft ditiadakan: perubahan admin langsung berlaku. Baris yang masih berstatus draft dianggap sudah berlaku
 * (di server angkanya memang sudah terhitung), jadi hanya dicatat waktu berlakunya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('status_sync_persetujuan') && Schema::hasColumn('status_sync_persetujuan', 'disetujui_pada')) {
            DB::table('status_sync_persetujuan')->whereNull('disetujui_pada')->update([
                'disetujui_pada' => DB::raw('COALESCE(updated_at, created_at, NOW())'),
                'disetujui_oleh' => DB::raw('oleh_nama'),
            ]);
        }
    }

    public function down(): void
    {
    }
};
