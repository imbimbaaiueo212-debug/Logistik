<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pengali dan pembulatan harga jual yang bisa diubah per Item (dipakai saat admin menyetujui). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('items', 'pengali_jual')) {
            Schema::table('items', function (Blueprint $t) {
                $t->decimal('pengali_jual', 8, 4)->nullable();
                $t->integer('pembulatan_jual')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('items', 'pengali_jual')) {
            Schema::table('items', fn (Blueprint $t) => $t->dropColumn(['pengali_jual', 'pembulatan_jual']));
        }
    }
};
