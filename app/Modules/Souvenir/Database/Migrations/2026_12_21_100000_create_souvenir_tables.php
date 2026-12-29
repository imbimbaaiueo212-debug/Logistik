<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('souvenir_periodes')) {
            Schema::create('souvenir_periodes', function (Blueprint $t) {
                $t->id();
                $t->string('nama', 150);
                $t->string('edisi', 30)->nullable();
                $t->date('tanggal_input')->nullable();
                $t->text('keterangan')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('souvenir_items')) {
            Schema::create('souvenir_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('periode_id');
                $t->unsignedInteger('no_urut')->nullable();
                $t->string('kode_stokis', 30)->index();
                $t->string('nama_stokis', 150);
                $t->unsignedInteger('qty')->default(0);
                $t->unsignedInteger('qty_diserahkan')->default(0);
                $t->date('tgl_serah_terakhir')->nullable();
                $t->string('id_record', 30)->nullable();
                $t->string('no_cab', 12)->nullable();
                $t->string('nama_unit', 190)->nullable();
                $t->string('jenis_unit', 40)->nullable();
                $t->string('status_unit', 40)->nullable();
                $t->string('no_telp', 60)->nullable();
                $t->text('alamat')->nullable();
                $t->string('kab_kota', 120)->nullable();
                $t->string('provinsi', 120)->nullable();
                $t->timestamps();

                $t->unique(['periode_id', 'id_record'], 'uq_souvenir_periode_unit');
                $t->index(['periode_id', 'kode_stokis'], 'idx_souvenir_periode_stokis');
                $t->foreign('periode_id')->references('id')->on('souvenir_periodes')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('souvenir_serah_terimas')) {
            Schema::create('souvenir_serah_terimas', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('periode_id')->index();
                $t->unsignedBigInteger('item_id')->index();
                $t->string('kode_stokis', 30)->index();
                $t->string('batch', 40)->index();
                $t->date('tgl_serah');
                $t->unsignedInteger('qty');
                $t->string('penerima', 150);
                $t->string('keterangan', 255)->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->timestamp('dibatalkan_at')->nullable();
                $t->unsignedBigInteger('dibatalkan_oleh')->nullable();
                $t->string('alasan_batal', 255)->nullable();
                $t->timestamps();

                $t->foreign('item_id')->references('id')->on('souvenir_items')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('souvenir_serah_terimas');
        Schema::dropIfExists('souvenir_items');
        Schema::dropIfExists('souvenir_periodes');
    }
};
