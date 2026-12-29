<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Item: data biMBA (Satuan Jual, Isi Jual) dipisah dari data Supplier (Satuan, Isi). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('items', 'satuan_jual')) {
            Schema::table('items', function (Blueprint $table) {
                $table->string('satuan_jual')->nullable()->after('isi');
                $table->integer('isi_jual')->nullable()->after('satuan_jual');
            });
            // data lama: isi jual = isi yang sudah dipakai selama ini (harga & publish tidak berubah)
            DB::table('items')->whereNull('isi_jual')->update(['isi_jual' => DB::raw('isi')]);
        }
        if (! Schema::hasColumn('products', 'satuan_jual')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('satuan_jual')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('items', 'satuan_jual')) {
            Schema::table('items', fn (Blueprint $t) => $t->dropColumn(['satuan_jual', 'isi_jual']));
        }
        if (Schema::hasColumn('products', 'satuan_jual')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropColumn('satuan_jual'));
        }
    }
};
