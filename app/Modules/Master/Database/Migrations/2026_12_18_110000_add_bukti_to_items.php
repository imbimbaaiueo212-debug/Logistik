<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bukti (PDF/gambar) wajib untuk Item baru: dasar harga beli yang diajukan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            if (! Schema::hasColumn('items', 'bukti_path')) {
                $table->string('bukti_path', 255)->nullable();
            }
            if (! Schema::hasColumn('items', 'bukti_nama')) {
                $table->string('bukti_nama', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['bukti_path', 'bukti_nama']);
        });
    }
};
