<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_ditolak_minimum')) {
            return;
        }

        Schema::create('order_ditolak_minimum', function (Blueprint $t) {
            $t->id();
            $t->string('sumber', 20);                 // jkt | jktp | lg | lgp
            $t->string('id_pesan', 100);
            $t->string('customer', 191)->nullable();
            $t->text('alasan');                        // mis. "PCA7K1A: pesan 200, minimum 500"
            $t->dateTime('ditolak_pada');
            $t->timestamps();
            $t->unique(['sumber', 'id_pesan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_ditolak_minimum');
    }
};
