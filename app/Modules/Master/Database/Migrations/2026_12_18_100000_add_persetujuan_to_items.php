<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persetujuan Item baru: Item yang baru dibuat berstatus "menunggu", baru masuk Produk (Rekap) setelah
 * disetujui admin. Item lama otomatis "disetujui".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            if (! Schema::hasColumn('items', 'persetujuan')) {
                $table->string('persetujuan', 20)->default('disetujui')->index();   // menunggu | disetujui | ditolak
            }
            if (! Schema::hasColumn('items', 'supplier_id')) {
                $table->unsignedBigInteger('supplier_id')->nullable();
            }
            if (! Schema::hasColumn('items', 'harga_beli_awal')) {
                $table->decimal('harga_beli_awal', 15, 2)->nullable();
            }
            if (! Schema::hasColumn('items', 'catatan_persetujuan')) {
                $table->string('catatan_persetujuan', 500)->nullable();
            }
            if (! Schema::hasColumn('items', 'dibuat_oleh')) {
                $table->unsignedBigInteger('dibuat_oleh')->nullable();
            }
            if (! Schema::hasColumn('items', 'diputuskan_oleh')) {
                $table->unsignedBigInteger('diputuskan_oleh')->nullable();
            }
            if (! Schema::hasColumn('items', 'diputuskan_pada')) {
                $table->timestamp('diputuskan_pada')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            foreach (['persetujuan', 'supplier_id', 'harga_beli_awal', 'catatan_persetujuan', 'dibuat_oleh', 'diputuskan_oleh', 'diputuskan_pada'] as $k) {
                if (Schema::hasColumn('items', $k)) {
                    $table->dropColumn($k);
                }
            }
        });
    }
};
