<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan pondasi Item:
 * - berat di Item memakai ketelitian yang sama dengan products (4 desimal), sebelumnya terpotong 3 desimal;
 * - Isi blok Supplier dipisah dari Isi Jual (biMBA): products.isi_supplier ditampilkan di Rekap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('berat_satuan', 12, 4)->nullable()->change();
            $table->decimal('berat_paket', 15, 4)->nullable()->change();
        });

        if (! Schema::hasColumn('products', 'isi_supplier')) {
            Schema::table('products', function (Blueprint $table) {
                $table->integer('isi_supplier')->nullable();
            });
        }

        // kembalikan berat yang terpotong saat penyalinan awal (ambil lagi dari products)
        DB::statement('UPDATE items i JOIN products p ON p.id = i.product_id SET i.berat_satuan = p.berat_satuan, i.berat_paket = p.berat_paket');

        // Isi blok Supplier: data lama = harga supplier per satuan (1), Isi Jual tetap isi paket yang dipakai selama ini
        DB::statement('UPDATE items SET isi = 1 WHERE isi_jual IS NOT NULL AND isi_jual > 1 AND isi = isi_jual');
        DB::statement('UPDATE products p JOIN items i ON i.product_id = p.id SET p.isi_supplier = i.isi');
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'isi_supplier')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropColumn('isi_supplier'));
        }
    }
};
