<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Modul akses untuk semua menu sidebar yang bisa diberikan: Master Gudang, Pembelian, Stok & Gudang (Kasdana sudah ada). */
return new class extends Migration
{
    private array $modul = [
        'master_gudang' => 'Master Gudang',
        'pembelian'     => 'Pembelian',
        'stok_gudang'   => 'Stok & Gudang',
    ];

    public function up(): void
    {
        foreach ($this->modul as $key => $nama) {
            if (! DB::table('modules')->where('key', $key)->exists()) {
                DB::table('modules')->insert(['key' => $key, 'name' => $nama, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('modules')->whereIn('key', array_keys($this->modul))->delete();
    }
};
