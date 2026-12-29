<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('product_moq')) {
            return;
        }
        Schema::create('product_moq', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('supplier_id');
            $t->unsignedInteger('moq');
            $t->string('catatan', 190)->nullable();
            $t->timestamps();
            $t->unique(['product_id', 'supplier_id']);
            $t->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_moq');
    }
};
