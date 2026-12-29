<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Modul akses "Kasdana" (menu Kasdana bisa diberikan tersendiri, tidak lagi harus lewat modul Penjualan). */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('modules')->where('key', 'kasdana')->exists()) {
            DB::table('modules')->insert(['key' => 'kasdana', 'name' => 'Kasdana', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('modules')->where('key', 'kasdana')->delete();
    }
};
