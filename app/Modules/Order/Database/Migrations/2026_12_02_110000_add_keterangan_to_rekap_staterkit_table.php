<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel rekap_staterkit diperluas menjadi "Penyesuaian dari Excel": selain Staterkit juga
 * penjualan yang hanya tercatat di Excel (di luar aplikasi). Dibedakan lewat kolom keterangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rekap_staterkit') || Schema::hasColumn('rekap_staterkit', 'keterangan')) {
            return;
        }
        Schema::table('rekap_staterkit', function (Blueprint $t) {
            $t->string('keterangan', 60)->default('Staterkit')->after('label');
        });
        Schema::table('rekap_staterkit', function (Blueprint $t) {
            $t->dropUnique(['tahun', 'bulan', 'label']);
            $t->unique(['tahun', 'bulan', 'label', 'keterangan'], 'rekap_staterkit_unik');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('rekap_staterkit') && Schema::hasColumn('rekap_staterkit', 'keterangan')) {
            Schema::table('rekap_staterkit', function (Blueprint $t) {
                $t->dropUnique('rekap_staterkit_unik');
                $t->dropColumn('keterangan');
            });
            Schema::table('rekap_staterkit', function (Blueprint $t) {
                $t->unique(['tahun', 'bulan', 'label']);
            });
        }
    }
};
