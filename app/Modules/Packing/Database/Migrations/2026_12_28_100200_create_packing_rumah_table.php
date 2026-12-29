<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Packing untuk DLC, EBT, INV, BSS, Logistik Aktif dan Logistik Pasif (lanjutan dari qc_outgoing_rumah). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('packing_rumah')) {
            return;
        }

        Schema::create('packing_rumah', function (Blueprint $table) {
            $table->id();
            $table->string('sumber', 20);
            $table->unsignedBigInteger('realisasi_id');
            $table->unsignedBigInteger('qc_outgoing_rumah_id')->nullable()->index();
            $table->string('no_pl')->nullable()->index();
            $table->dateTime('tgl_turun_pl')->nullable();
            $table->string('nama_unit')->nullable();
            $table->string('pengiriman')->nullable();
            $table->string('service_pengiriman')->nullable();
            $table->text('nama_barang')->nullable();
            $table->string('kategori_order', 50)->nullable();
            $table->dateTime('tgl_bayar')->nullable();
            $table->decimal('jumlah_bayar', 15, 2)->nullable()->default(0);
            $table->dateTime('tgl_estimasi')->nullable();
            $table->decimal('berat', 12, 2)->nullable();
            $table->decimal('berat_aktual', 10, 3)->nullable();
            $table->string('koli')->nullable();
            $table->date('tgl_packing')->nullable();
            $table->string('status_packing')->default('Pending'); // Pending / Proses / Selesai
            $table->string('pic_packing')->nullable();
            $table->string('nama_packer')->nullable();
            $table->timestamp('packing_at')->nullable();
            $table->unsignedBigInteger('packing_by')->nullable();
            $table->string('kode_packing')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('keterangan_packing')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['sumber', 'realisasi_id'], 'uq_packing_rumah_sumber_realisasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packing_rumah');
    }
};
