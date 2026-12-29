<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('quotations')) {
            Schema::table('quotations', function (Blueprint $t) {
                if (! Schema::hasColumn('quotations', 'disetujui_oleh')) {
                    $t->string('disetujui_oleh')->nullable();
                }
                if (! Schema::hasColumn('quotations', 'disetujui_pada')) {
                    $t->timestamp('disetujui_pada')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $t) {
            foreach (['disetujui_oleh', 'disetujui_pada'] as $k) {
                if (Schema::hasColumn('quotations', $k)) {
                    $t->dropColumn($k);
                }
            }
        });
    }
};
