<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sync_proses')) {
            return;
        }

        Schema::create('sync_proses', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 20);                       // jakarta | logistik
            $t->string('status', 15)->default('jalan');    // jalan | gagal | selesai | batal
            $t->longText('keadaan')->nullable();           // JSON: langkah, order terakhir, total per langkah
            $t->text('pesan')->nullable();
            $t->unsignedTinyInteger('gagal_berturut')->default(0);
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_nama', 100)->nullable();
            $t->dateTime('kunci_sampai')->nullable();
            $t->dateTime('heartbeat_at')->nullable();
            $t->dateTime('mulai_at')->nullable();
            $t->dateTime('selesai_at')->nullable();
            $t->timestamps();
            $t->index(['jenis', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_proses');
    }
};
