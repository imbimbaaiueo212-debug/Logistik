<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** SKU = Label (kode SKU biMBA Shop). Isi SKU yang masih kosong dari Label. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->whereNotNull('label')->where('label', '!=', '')
            ->where(fn ($q) => $q->whereNull('sku')->orWhere('sku', ''))
            ->update(['sku' => DB::raw('label')]);
    }

    public function down(): void
    {
        // tidak dikembalikan
    }
};
