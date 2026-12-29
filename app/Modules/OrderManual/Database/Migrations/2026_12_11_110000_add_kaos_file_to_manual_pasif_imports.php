<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Berkas Kaos & ATK ikut disimpan bersama import Modul Pasif (satu import = dua berkas, satu order per unit). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manual_pasif_imports', function (Blueprint $t) {
            foreach (['path_kaos' => 255, 'nama_file_kaos' => 255, 'sheet_kaos' => 100, 'periode_kaos' => 150] as $k => $len) {
                if (! Schema::hasColumn('manual_pasif_imports', $k)) {
                    $t->string($k, $len)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('manual_pasif_imports', function (Blueprint $t) {
            foreach (['path_kaos', 'nama_file_kaos', 'sheet_kaos', 'periode_kaos'] as $k) {
                if (Schema::hasColumn('manual_pasif_imports', $k)) {
                    $t->dropColumn($k);
                }
            }
        });
    }
};
