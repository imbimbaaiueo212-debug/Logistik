<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('souvenir_serah_terimas') && ! Schema::hasColumn('souvenir_serah_terimas', 'tanda_tangan')) {
            Schema::table('souvenir_serah_terimas', function (Blueprint $t) {
                $t->mediumText('tanda_tangan')->nullable()->after('keterangan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('souvenir_serah_terimas', 'tanda_tangan')) {
            Schema::table('souvenir_serah_terimas', function (Blueprint $t) {
                $t->dropColumn('tanda_tangan');
            });
        }
    }
};
