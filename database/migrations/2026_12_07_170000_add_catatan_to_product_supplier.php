<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_supplier') && ! Schema::hasColumn('product_supplier', 'catatan')) {
            Schema::table('product_supplier', function (Blueprint $t) {
                $t->string('catatan', 500)->nullable()->after('price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_supplier', 'catatan')) {
            Schema::table('product_supplier', function (Blueprint $t) {
                $t->dropColumn('catatan');
            });
        }
    }
};
