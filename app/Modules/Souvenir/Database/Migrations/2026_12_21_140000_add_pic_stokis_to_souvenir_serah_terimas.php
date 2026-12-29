<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('souvenir_serah_terimas') && ! Schema::hasColumn('souvenir_serah_terimas', 'pic_stokis')) {
            Schema::table('souvenir_serah_terimas', function (Blueprint $t) {
                $t->string('pic_stokis', 150)->nullable()->after('penerima');
            });
        }
    }

    public function down(): void
    {
    }
};
