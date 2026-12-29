<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('item_update_usulan')) {
            return;
        }
        Schema::create('item_update_usulan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('supplier_id');
            $t->unsignedInteger('moq')->nullable();
            $t->string('ukuran', 50)->nullable();
            $t->unsignedInteger('hal')->nullable();
            $t->string('catatan', 190)->nullable();
            $t->string('status', 20)->default('menunggu');
            $t->unsignedBigInteger('diusulkan_oleh')->nullable();
            $t->unsignedBigInteger('diputuskan_oleh')->nullable();
            $t->timestamp('diputuskan_pada')->nullable();
            $t->string('alasan_tolak', 190)->nullable();
            $t->timestamps();
            $t->index(['status', 'product_id']);
            $t->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_update_usulan');
    }
};
