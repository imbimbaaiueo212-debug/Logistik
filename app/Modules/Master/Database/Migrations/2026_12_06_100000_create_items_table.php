<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pondasi baru: tabel Item = sumber data produk TANPA harga (bisa dibuat/diedit/dihapus).
 * Tabel products tetap ada sebagai Rekap (dipakai modul lain lewat product_id), harga hanya lewat Penyesuaian Harga.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('items')) {
            Schema::create('items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->nullable()->unique(); // baris Rekap (products) pasangan item ini
                $table->string('jenis')->nullable();
                $table->string('kategori')->nullable();
                $table->unsignedBigInteger('kategori_id')->nullable();
                $table->string('sub_kategori')->nullable();
                $table->string('label')->nullable()->index();
                $table->string('sku')->nullable();
                $table->string('name');
                $table->string('satuan')->nullable();
                $table->decimal('berat_satuan', 10, 3)->nullable();
                $table->decimal('berat_paket', 10, 3)->nullable();
                $table->integer('isi')->nullable();
                $table->string('status')->nullable();
                $table->string('role')->nullable();
                $table->date('tanggal_rilis')->nullable();
                $table->integer('hal')->nullable();
                $table->integer('lembar')->nullable();
                $table->string('kertas')->nullable();
                $table->timestamps();
            });
        }

        // produk yang dihapus lewat Item disembunyikan dari Rekap (baris & riwayatnya tetap ada)
        if (! Schema::hasColumn('products', 'item_dihapus_pada')) {
            Schema::table('products', function (Blueprint $table) {
                $table->timestamp('item_dihapus_pada')->nullable();
            });
        }

        // salin data produk yang ada sekarang menjadi Item (tanpa harga), hanya bila Item masih kosong
        if (DB::table('items')->count() === 0) {
            DB::table('products')->orderBy('id')->chunk(300, function ($rows) {
                $isi = [];
                foreach ($rows as $p) {
                    $isi[] = [
                        'product_id' => $p->id, 'jenis' => $p->jenis, 'kategori' => $p->kategori, 'kategori_id' => $p->kategori_id,
                        'sub_kategori' => $p->sub_kategori, 'label' => $p->label, 'sku' => $p->sku, 'name' => $p->name,
                        'satuan' => $p->satuan, 'berat_satuan' => $p->berat_satuan, 'berat_paket' => $p->berat_paket,
                        'isi' => $p->isi, 'status' => $p->status, 'role' => $p->role, 'tanggal_rilis' => $p->tanggal_rilis,
                        'hal' => $p->hal, 'lembar' => $p->lembar, 'kertas' => $p->kertas,
                        'created_at' => now(), 'updated_at' => now(),
                    ];
                }
                DB::table('items')->insert($isi);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
        if (Schema::hasColumn('products', 'item_dihapus_pada')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropColumn('item_dihapus_pada'));
        }
    }
};
