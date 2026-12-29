<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['items', 'products'] as $tabel) {
            if (! Schema::hasColumn($tabel, 'ukuran')) {
                Schema::table($tabel, fn (Blueprint $t) => $t->string('ukuran', 50)->nullable());
            }
            if (! Schema::hasColumn($tabel, 'min_order')) {
                Schema::table($tabel, fn (Blueprint $t) => $t->unsignedInteger('min_order')->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (['items', 'products'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn(['ukuran', 'min_order']));
        }
    }
};
