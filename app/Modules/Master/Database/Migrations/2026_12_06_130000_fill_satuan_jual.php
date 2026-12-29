<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Satuan Jual yang masih kosong diisi: Paket bila Isi Jual lebih dari 1, selain itu Satuan (sama dengan yang selama ini tampil di Rekap). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE items SET satuan_jual = IF(COALESCE(isi_jual, isi, 1) > 1, 'Paket', 'Satuan') WHERE satuan_jual IS NULL OR satuan_jual = ''");
        DB::statement('UPDATE products p JOIN items i ON i.product_id = p.id SET p.satuan_jual = i.satuan_jual');
    }

    public function down(): void
    {
    }
};
