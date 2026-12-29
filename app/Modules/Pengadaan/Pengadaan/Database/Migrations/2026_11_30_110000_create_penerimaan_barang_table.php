<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penerimaan barang hasil import Excel (sheet "Penerimaan MBA" dan "Penerimaan Majalah")
        Schema::create('penerimaan_barang', function (Blueprint $table) {
            $table->id();
            $table->string('sumber', 10)->index();              // mba | majalah
            $table->string('no_faktur', 80)->nullable();
            $table->date('tanggal')->index();
            $table->string('supplier', 150)->nullable();
            $table->string('label', 80)->index();               // label produk di Master Product
            $table->string('nama_barang', 255)->nullable();
            $table->bigInteger('jumlah')->default(0);
            $table->text('keterangan')->nullable();
            $table->boolean('batal')->default(false);           // keterangan CANCEL: tidak dihitung di rekap
            $table->char('kunci', 32)->unique();                // anti dobel saat file yang sama diimport ulang
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_barang');
    }
};
