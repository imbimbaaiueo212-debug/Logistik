<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rekap_penjualan_arsip')) {
            return;
        }

        Schema::create('rekap_penjualan_arsip', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 190);
            $t->unsignedSmallInteger('tahun')->index();
            $t->date('dari_tgl')->nullable();
            $t->date('sampai_tgl')->nullable();
            $t->string('periode_label', 250)->nullable();
            $t->unsignedInteger('jumlah_produk')->default(0);
            $t->bigInteger('total_qty')->default(0);
            $t->decimal('total_rp', 18, 2)->default(0);
            $t->text('filter')->nullable();
            $t->longText('data');
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_penjualan_arsip');
    }
};
