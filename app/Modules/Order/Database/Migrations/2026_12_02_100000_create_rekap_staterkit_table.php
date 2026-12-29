<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pemakaian Staterkit per produk per bulan (bukan order, jadi diisi manual).
 * Dipakai Rekap Penjualan pada Status "Seperti Excel stok" (Excel menghitungnya di TOTAL JUAL).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rekap_staterkit')) {
            return;
        }
        Schema::create('rekap_staterkit', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedTinyInteger('bulan');
            $t->string('label', 100);
            $t->integer('qty')->default(0);
            $t->timestamps();
            $t->unique(['tahun', 'bulan', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_staterkit');
    }
};
