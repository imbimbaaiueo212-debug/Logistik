<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Usulan Harga Jual (paket) yang diketik dari tabel Item; dipakai saat admin menyetujui Item. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('items', 'harga_jual_usulan')) {
            Schema::table('items', fn (Blueprint $t) => $t->decimal('harga_jual_usulan', 15, 2)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('items', 'harga_jual_usulan')) {
            Schema::table('items', fn (Blueprint $t) => $t->dropColumn('harga_jual_usulan'));
        }
    }
};
