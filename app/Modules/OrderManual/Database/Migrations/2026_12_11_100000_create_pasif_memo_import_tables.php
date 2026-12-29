<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Import Memo Pasif: Modul Pasif dan Kaos & ATK Pasif (dua jenis, masing-masing menjadi order sendiri).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('manual_pasif_imports')) {
            Schema::create('manual_pasif_imports', function (Blueprint $t) {
                $t->id();
                $t->string('jenis', 30)->index();          // modul_pasif | kaos_atk_pasif
                $t->string('periode', 150)->nullable();    // mis. "Modul Pasif 01-04 DESEMBER 2026"
                $t->string('sheet', 100)->nullable();
                $t->string('nama_file')->nullable();
                $t->string('path')->nullable();            // berkas asli (storage/app)
                $t->unsignedInteger('jumlah_unit')->default(0);
                $t->unsignedInteger('jumlah_baris')->default(0);
                $t->text('ringkasan')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('manual_pasif_alias')) {
            Schema::create('manual_pasif_alias', function (Blueprint $t) {
                $t->id();
                $t->string('nama_norm', 150)->unique();     // nama unit di Excel (dinormalkan)
                $t->string('nama_excel', 150)->nullable();
                $t->string('billing_first_name', 150);      // nama unit di biMBA Shop
                $t->string('billing_last_name', 50)->nullable(); // No Cab
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('manual_pasif_kaos_detail')) {
            Schema::create('manual_pasif_kaos_detail', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('import_id')->index();
                $t->string('manual_id', 30)->nullable()->index();
                $t->string('nama_unit', 150)->nullable();
                $t->string('no_kw', 50)->nullable();
                $t->date('tgl_bayar')->nullable();
                $t->string('nim', 50)->nullable();
                $t->string('nama_murid', 150)->nullable();
                $t->text('rincian')->nullable();           // JSON: [{kode, qty}]
                $t->timestamps();
            });
        }

        Schema::table('manual_modul_orders', function (Blueprint $t) {
            if (! Schema::hasColumn('manual_modul_orders', 'jenis_pasif')) {
                $t->string('jenis_pasif', 30)->nullable()->index();
            }
            if (! Schema::hasColumn('manual_modul_orders', 'import_id')) {
                $t->unsignedBigInteger('import_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_pasif_kaos_detail');
        Schema::dropIfExists('manual_pasif_alias');
        Schema::dropIfExists('manual_pasif_imports');
        Schema::table('manual_modul_orders', function (Blueprint $t) {
            foreach (['jenis_pasif', 'import_id'] as $k) {
                if (Schema::hasColumn('manual_modul_orders', $k)) {
                    $t->dropColumn($k);
                }
            }
        });
    }
};
