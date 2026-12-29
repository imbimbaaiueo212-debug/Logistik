<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Wadah bukti: satu bukti untuk semua Item dengan Tanggal Rilis yang sama. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('item_bukti')) {
            Schema::create('item_bukti', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->string('bukti_path', 255)->nullable();
                $table->string('bukti_nama', 255)->nullable();
                $table->unsignedBigInteger('diunggah_oleh')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('items', 'harga_bukti')) {
            Schema::table('items', fn (Blueprint $t) => $t->decimal('harga_bukti', 15, 2)->nullable());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('item_bukti');
        if (Schema::hasColumn('items', 'harga_bukti')) {
            Schema::table('items', fn (Blueprint $t) => $t->dropColumn('harga_bukti'));
        }
    }
};
