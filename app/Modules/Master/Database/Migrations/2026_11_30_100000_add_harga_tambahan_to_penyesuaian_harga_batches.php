<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyesuaian_harga_batches', function (Blueprint $table) {
            if (! Schema::hasColumn('penyesuaian_harga_batches', 'harga_tambahan')) {
                // Harga tambahan (Rp per satuan), ditambahkan setelah dikali pengali dan sebelum pembulatan. Kosong = 0
                $table->unsignedInteger('harga_tambahan')->nullable()->after('pembulatan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penyesuaian_harga_batches', function (Blueprint $table) {
            if (Schema::hasColumn('penyesuaian_harga_batches', 'harga_tambahan')) {
                $table->dropColumn('harga_tambahan');
            }
        });
    }
};
