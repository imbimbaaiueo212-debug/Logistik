<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'belum_acc')) {
            Schema::table('products', function (Blueprint $table) {
                // 1 = produk baru yang belum di-ACC Jual di Penyesuaian Harga: belum tampil di Master Produk (Rekap)
                $table->boolean('belum_acc')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'belum_acc')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('belum_acc');
            });
        }
    }
};
