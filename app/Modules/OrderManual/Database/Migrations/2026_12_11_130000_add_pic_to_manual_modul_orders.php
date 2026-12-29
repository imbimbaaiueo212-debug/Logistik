<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PIC = nama pengguna yang membuat order (terisi otomatis saat simpan, tidak bisa diubah). */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('manual_modul_orders') && ! Schema::hasColumn('manual_modul_orders', 'pic')) {
            Schema::table('manual_modul_orders', function (Blueprint $table) {
                $table->string('pic', 100)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('manual_modul_orders', 'pic')) {
            Schema::table('manual_modul_orders', function (Blueprint $table) {
                $table->dropColumn('pic');
            });
        }
    }
};
