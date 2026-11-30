<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat perubahan (edit) baris penerimaan: siapa, kapan, apa yang berubah, dan alasannya
        Schema::create('penerimaan_barang_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('penerimaan_barang_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('perubahan');                  // mis. "Jumlah: 600 → 650"
            $table->text('alasan')->nullable();         // keterangan perubahan dari pengedit
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_barang_log');
    }
};
