<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penerimaan_barang') && ! Schema::hasColumn('penerimaan_barang', 'purchase_order_item_id')) {
            Schema::table('penerimaan_barang', function (Blueprint $t) {
                $t->unsignedBigInteger('purchase_order_item_id')->nullable()->index();
            });
        }

        if (Schema::hasTable('purchase_orders') && ! Schema::hasColumn('purchase_orders', 'no_quot')) {
            Schema::table('purchase_orders', function (Blueprint $t) {
                $t->string('no_quot', 30)->nullable()->index();
            });
        }

        if (Schema::hasTable('purchase_order_items') && ! Schema::hasColumn('purchase_order_items', 'qty_tutup')) {
            Schema::table('purchase_order_items', function (Blueprint $t) {
                $t->unsignedInteger('qty_tutup')->default(0);
                $t->string('alasan_tutup', 250)->nullable();
                $t->unsignedBigInteger('ditutup_oleh')->nullable();
                $t->timestamp('ditutup_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penerimaan_barang', 'purchase_order_item_id')) {
            Schema::table('penerimaan_barang', fn (Blueprint $t) => $t->dropColumn('purchase_order_item_id'));
        }
        if (Schema::hasColumn('purchase_orders', 'no_quot')) {
            Schema::table('purchase_orders', fn (Blueprint $t) => $t->dropColumn('no_quot'));
        }
        if (Schema::hasColumn('purchase_order_items', 'qty_tutup')) {
            Schema::table('purchase_order_items', fn (Blueprint $t) => $t->dropColumn(['qty_tutup', 'alasan_tutup', 'ditutup_oleh', 'ditutup_at']));
        }
    }
};
