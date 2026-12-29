<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyesuaian_harga', function (Blueprint $table) {
            if (! Schema::hasColumn('penyesuaian_harga', 'ditolak_beli_pada')) {
                $table->timestamp('ditolak_beli_pada')->nullable();
            }
            if (! Schema::hasColumn('penyesuaian_harga', 'ditolak_jual_pada')) {
                $table->timestamp('ditolak_jual_pada')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('penyesuaian_harga', function (Blueprint $table) {
            $table->dropColumn(['ditolak_beli_pada', 'ditolak_jual_pada']);
        });
    }
};
