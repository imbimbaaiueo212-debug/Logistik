<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('souvenir_akses')) {
            Schema::create('souvenir_akses', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('periode_id');
                $t->string('kode_stokis', 30);
                $t->string('token', 64)->unique();
                $t->string('pin_hash', 100)->nullable();
                $t->boolean('aktif')->default(true);
                $t->date('berlaku_sampai')->nullable();
                $t->timestamp('terakhir_dibuka_at')->nullable();
                $t->unsignedBigInteger('dibuat_oleh')->nullable();
                $t->timestamps();

                $t->unique(['periode_id', 'kode_stokis'], 'uq_souvenir_akses_stokis');
                $t->foreign('periode_id')->references('id')->on('souvenir_periodes')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('souvenir_serah_terimas') && ! Schema::hasColumn('souvenir_serah_terimas', 'via')) {
            Schema::table('souvenir_serah_terimas', function (Blueprint $t) {
                $t->string('via', 10)->default('admin')->after('tanda_tangan');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('souvenir_akses');
    }
};
