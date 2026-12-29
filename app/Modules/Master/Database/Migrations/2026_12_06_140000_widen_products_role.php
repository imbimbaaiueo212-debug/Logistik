<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Role produk boleh diisi bebas (bukan hanya jual / tidak_dijual / stock): products.role dari ENUM menjadi teks. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE products MODIFY role VARCHAR(100) NULL');
    }

    public function down(): void
    {
    }
};
