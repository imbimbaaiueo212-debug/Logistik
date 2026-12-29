<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QC Outgoing untuk DLC, EBT, INV, BSS, Logistik Aktif dan Logistik Pasif.
 * Satu baris per Rekap Aktual: (sumber, realisasi_id) unik.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('qc_outgoing_rumah')) {
            return;
        }

        Schema::create('qc_outgoing_rumah', function (Blueprint $table) {
            $table->id();
            $table->string('sumber', 20);
            $table->unsignedBigInteger('realisasi_id');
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
            $table->string('nama_stokis')->nullable();
            $table->decimal('order_weight', 12, 2)->nullable();
            $table->string('kode_qc')->nullable();
            $table->timestamp('tgl_qc')->nullable();
            $table->string('status_qc')->default('Pending');
            $table->string('pic_qc')->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['sumber', 'realisasi_id'], 'uq_qc_rumah_sumber_realisasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qc_outgoing_rumah');
    }
};
