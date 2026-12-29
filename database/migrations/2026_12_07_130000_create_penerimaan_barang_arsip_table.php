<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penerimaan_barang_arsip')) {
            return;
        }

        Schema::create('penerimaan_barang_arsip', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 190);
            $t->unsignedSmallInteger('tahun')->index();
            $t->date('dari_tgl')->nullable();
            $t->date('sampai_tgl')->nullable();
            $t->unsignedInteger('baris_mba')->default(0);
            $t->unsignedInteger('baris_majalah')->default(0);
            $t->bigInteger('total_jumlah')->default(0);
            $t->text('filter')->nullable();
            $t->longText('data');
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_barang_arsip');
    }
};
