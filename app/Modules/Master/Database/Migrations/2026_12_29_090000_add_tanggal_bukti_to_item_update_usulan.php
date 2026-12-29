<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('item_update_usulan')) {
            return;
        }
        Schema::table('item_update_usulan', function (Blueprint $t) {
            if (! Schema::hasColumn('item_update_usulan', 'tanggal_rilis')) { $t->date('tanggal_rilis')->nullable(); }
            if (! Schema::hasColumn('item_update_usulan', 'bukti_path')) { $t->string('bukti_path', 255)->nullable(); }
            if (! Schema::hasColumn('item_update_usulan', 'bukti_nama')) { $t->string('bukti_nama', 250)->nullable(); }
        });
    }

    public function down(): void
    {
    }
};
