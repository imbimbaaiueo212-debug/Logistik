<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('po_kelebihan')) {
            return;
        }

        Schema::create('po_kelebihan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('purchase_order_item_id')->index();
            $t->string('jenis', 12);                       // extra | ditagih | retur
            $t->unsignedInteger('qty');
            $t->decimal('harga', 15, 2)->nullable();        // harga per unit untuk "ditagih"
            $t->string('no_tagihan', 60)->nullable();       // nomor tagihan dari supplier
            $t->decimal('nilai_tagihan', 15, 2)->nullable();
            $t->date('tgl_tagihan')->nullable();
            $t->string('catatan', 250)->nullable();
            $t->unsignedBigInteger('diputuskan_oleh')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_kelebihan');
    }
};
