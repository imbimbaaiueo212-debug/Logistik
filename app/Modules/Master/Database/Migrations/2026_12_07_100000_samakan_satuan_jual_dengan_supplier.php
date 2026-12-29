<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Isi Jual 1 (atau kosong): Satuan Jual disamakan dengan Satuan supplier (Exp tetap Exp, Pcs tetap Pcs),
 * menggantikan tulisan "Satuan". Yang Isi Jual-nya lebih dari 1 tetap Paket. Satuan Jual yang diisi sendiri tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE items SET satuan_jual = satuan
            WHERE COALESCE(isi_jual, isi, 1) <= 1
              AND (satuan_jual IS NULL OR satuan_jual = '' OR LOWER(TRIM(satuan_jual)) = 'satuan')
              AND satuan IS NOT NULL AND satuan <> ''");

        DB::statement("UPDATE products
            SET satuan_jual = satuan
            WHERE COALESCE(isi, 1) <= 1
              AND (satuan_jual IS NULL OR satuan_jual = '' OR LOWER(TRIM(satuan_jual)) = 'satuan')
              AND satuan IS NOT NULL AND satuan <> ''");
    }

    public function down(): void
    {
    }
};
