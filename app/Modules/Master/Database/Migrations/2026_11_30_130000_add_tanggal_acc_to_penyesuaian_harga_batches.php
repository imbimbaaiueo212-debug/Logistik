<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyesuaian_harga_batches', function (Blueprint $table) {
            // Tanggal ACC yang diisi manual (tanggal pada dokumen ACC), terpisah dari waktu klik di aplikasi
            if (! Schema::hasColumn('penyesuaian_harga_batches', 'tanggal_acc_beli')) {
                $table->date('tanggal_acc_beli')->nullable()->after('acc_beli_at');
            }
            if (! Schema::hasColumn('penyesuaian_harga_batches', 'tanggal_acc_jual')) {
                $table->date('tanggal_acc_jual')->nullable()->after('published_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penyesuaian_harga_batches', function (Blueprint $table) {
            foreach (['tanggal_acc_beli', 'tanggal_acc_jual'] as $k) {
                if (Schema::hasColumn('penyesuaian_harga_batches', $k)) {
                    $table->dropColumn($k);
                }
            }
        });
    }
};
