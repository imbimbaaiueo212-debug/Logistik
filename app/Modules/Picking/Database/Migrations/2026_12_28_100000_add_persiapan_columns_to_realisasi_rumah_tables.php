<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom Persiapan untuk rumah DLC, EBT, INV, BSS. Seperti Logistik, status Persiapan
 * disimpan di baris Rekap Aktual (realisasi_{rumah}) karena rumah ini tidak punya picking_pasif.
 */
return new class extends Migration
{
    private array $tables = ['realisasi_dlc', 'realisasi_ebt', 'realisasi_inv', 'realisasi_bss'];

    public function up(): void
    {
        foreach ($this->tables as $tbl) {
            if (! Schema::hasTable($tbl)) {
                continue;
            }

            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                if (! Schema::hasColumn($tbl, 'tgl_terima')) {
                    $table->timestamp('tgl_terima')->nullable();
                }
                if (! Schema::hasColumn($tbl, 'tgl_picking')) {
                    $table->date('tgl_picking')->nullable();
                }
                if (! Schema::hasColumn($tbl, 'status_persiapan')) {
                    $table->string('status_persiapan')->default('Belum');
                }
                if (! Schema::hasColumn($tbl, 'pic')) {
                    $table->string('pic')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tbl) {
            if (! Schema::hasTable($tbl)) {
                continue;
            }

            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                foreach (['tgl_terima', 'tgl_picking', 'status_persiapan', 'pic'] as $col) {
                    if (Schema::hasColumn($tbl, $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
