<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pilihan submenu per user di dalam sebuah modul (mis. modul User: hanya "biMBA Shop").
 * Aturan: bila user punya baris untuk sebuah modul, hanya submenu itu yang tampil; tanpa baris = semua submenu modul tampil.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_menu_akses')) {
            Schema::create('user_menu_akses', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->index();
                $t->string('modul_key', 60);
                $t->string('menu_path', 255);
                $t->timestamps();
                $t->unique(['user_id', 'modul_key', 'menu_path'], 'uq_user_menu');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_menu_akses');
    }
};
