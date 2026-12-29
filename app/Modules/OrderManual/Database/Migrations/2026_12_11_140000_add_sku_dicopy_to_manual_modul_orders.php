<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tanda "SKU/Label sudah dicopy" pada daftar Manual Pemesanan Modul (hanya penanda, tidak bisa dihapus). */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('manual_modul_orders') && ! Schema::hasColumn('manual_modul_orders', 'sku_dicopy_at')) {
            Schema::table('manual_modul_orders', function (Blueprint $table) {
                $table->timestamp('sku_dicopy_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('manual_modul_orders', 'sku_dicopy_at')) {
            Schema::table('manual_modul_orders', function (Blueprint $table) {
                $table->dropColumn('sku_dicopy_at');
            });
        }
    }
};
