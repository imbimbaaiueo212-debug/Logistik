<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('penyesuaian_harga', 'harga_2026_asli')) {
            Schema::table('penyesuaian_harga', function (Blueprint $table) {
                // Harga 2026 dari dokumen percetakan, disimpan saat harga dihitung ulang dengan persentase (supaya bisa dikembalikan)
                $table->decimal('harga_2026_asli', 15, 2)->nullable()->after('harga_2026');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penyesuaian_harga', 'harga_2026_asli')) {
            Schema::table('penyesuaian_harga', function (Blueprint $table) {
                $table->dropColumn('harga_2026_asli');
            });
        }
    }
};
