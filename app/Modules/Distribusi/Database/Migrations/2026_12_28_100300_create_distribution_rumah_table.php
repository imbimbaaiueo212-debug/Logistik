<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ekspedisi (Distribution Order) untuk DLC, EBT, INV, BSS, Logistik Aktif dan Logistik Pasif. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('distribution_rumah')) {
            return;
        }

        Schema::create('distribution_rumah', function (Blueprint $table) {
            $table->id();
            $table->string('sumber', 20);
            $table->unsignedBigInteger('realisasi_id');
            $table->unsignedBigInteger('packing_rumah_id')->nullable()->index();
            $table->unsignedBigInteger('qc_outgoing_rumah_id')->nullable()->index();
            $table->string('no_pl')->nullable()->index();
            $table->dateTime('tgl_turun_pl')->nullable();
            $table->string('nama_unit')->nullable();
            $table->text('nama_barang')->nullable();
            $table->string('kategori_order', 50)->nullable();
            $table->dateTime('tgl_bayar')->nullable();
            $table->decimal('jumlah_bayar', 15, 2)->nullable()->default(0);
            $table->dateTime('tgl_estimasi')->nullable();
            $table->string('jenis_pengiriman')->nullable(); // diambil_sendiri / ekspedisi
            $table->string('ekspedisi')->nullable();
            $table->string('service')->nullable();
            $table->string('pengiriman')->nullable();
            $table->decimal('berat', 12, 2)->nullable();
            $table->decimal('berat_aktual', 10, 3)->nullable();
            $table->string('koli')->nullable();
            $table->string('status_distribusi')->default('Pending');
            $table->string('status_pengiriman')->nullable(); // belum_pickup / pickup / transit / hold / retur / delivered / missing
            $table->date('tgl_pickup')->nullable();
            $table->string('awb')->nullable();
            $table->string('no_resi')->nullable();
            $table->date('tgl_diterima')->nullable();
            $table->string('penerima')->nullable();
            $table->timestamp('distribution_at')->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['sumber', 'realisasi_id'], 'uq_distribution_rumah_sumber_realisasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribution_rumah');
    }
};
