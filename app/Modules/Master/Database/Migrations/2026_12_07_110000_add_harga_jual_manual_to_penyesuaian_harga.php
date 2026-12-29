<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Harga jual per SATUAN yang diisi manual untuk produk tertentu (tanpa rumus). Kosong = pakai rumus. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('penyesuaian_harga', 'harga_jual_manual')) {
            Schema::table('penyesuaian_harga', function (Blueprint $table) {
                $table->decimal('harga_jual_manual', 15, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penyesuaian_harga', 'harga_jual_manual')) {
            Schema::table('penyesuaian_harga', function (Blueprint $table) {
                $table->dropColumn('harga_jual_manual');
            });
        }
    }
};
