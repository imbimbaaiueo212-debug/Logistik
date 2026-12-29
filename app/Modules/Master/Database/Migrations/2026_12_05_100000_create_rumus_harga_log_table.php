<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Histori rumus harga jual (pengali Modul / selain Modul, pembulatan, harga tambahan) setiap kali disimpan atau diterapkan. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rumus_harga_log')) {
            Schema::create('rumus_harga_log', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('batch_id')->nullable()->index();
                $table->string('jenis', 20);                       // tercatat (data lama), simpan, terapkan
                $table->decimal('pengali_modul', 8, 4)->nullable();
                $table->decimal('pengali_lain', 8, 4)->nullable();
                $table->unsignedInteger('pembulatan')->nullable();
                $table->unsignedInteger('harga_tambahan')->nullable();
                $table->json('sebelum')->nullable();                // nilai rumus sebelum diubah (jenis simpan)
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_nama')->nullable();
                $table->string('catatan')->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        // Isi histori dari batch yang sudah ada (rumus yang tersimpan pada tiap batch)
        if (Schema::hasTable('penyesuaian_harga_batches') && DB::table('rumus_harga_log')->count() === 0) {
            foreach (DB::table('penyesuaian_harga_batches')->orderBy('id')->get() as $b) {
                DB::table('rumus_harga_log')->insert([
                    'batch_id'       => $b->id,
                    'jenis'          => 'tercatat',
                    'pengali_modul'  => $b->pengali_modul,
                    'pengali_lain'   => $b->pengali_lain,
                    'pembulatan'     => $b->pembulatan,
                    'harga_tambahan' => $b->harga_tambahan ?? 0,
                    'catatan'        => 'Dicatat dari data yang sudah ada',
                    'created_at'     => $b->published_at ?? $b->updated_at ?? $b->created_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rumus_harga_log');
    }
};
