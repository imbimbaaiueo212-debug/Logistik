<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('souvenir_serah_terimas') && ! Schema::hasColumn('souvenir_serah_terimas', 'foto_path')) {
            Schema::table('souvenir_serah_terimas', function (Blueprint $t) {
                $t->string('foto_path', 255)->nullable()->after('tanda_tangan');
            });
        }
    }

    public function down(): void
    {
    }
};
