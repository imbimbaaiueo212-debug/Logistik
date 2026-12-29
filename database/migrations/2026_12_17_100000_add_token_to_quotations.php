<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // token kunci Purchase Request, dibuat saat disetujui
        if (Schema::hasTable('quotations') && ! Schema::hasColumn('quotations', 'token')) {
            Schema::table('quotations', function (Blueprint $t) {
                $t->string('token', 10)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('quotations', 'token')) {
            Schema::table('quotations', fn (Blueprint $t) => $t->dropColumn('token'));
        }
    }
};
