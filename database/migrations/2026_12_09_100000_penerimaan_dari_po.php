<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nomor surat jalan dari supplier, per baris penerimaan
        if (Schema::hasTable('penerimaan_barang') && ! Schema::hasColumn('penerimaan_barang', 'no_surat_jalan')) {
            Schema::table('penerimaan_barang', function (Blueprint $t) {
                $t->string('no_surat_jalan', 80)->nullable();
            });
        }

        // Pengajuan kelebihan kiriman ke supplier (dicatat di aplikasi; penerimaan tanpa PO dibuat setelah disetujui)
        if (! Schema::hasTable('po_pengajuan_lebih')) {
            Schema::create('po_pengajuan_lebih', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('purchase_order_item_id')->index();
                $t->unsignedInteger('qty');
                $t->date('tanggal');
                $t->string('no_faktur', 60)->nullable();
                $t->string('no_surat_jalan', 80)->nullable();
                $t->string('sumber', 10)->default('mba');
                $t->string('status', 20)->default('diajukan')->index();   // diajukan | disetujui | ditolak | selesai
                $t->string('catatan', 250)->nullable();
                $t->unsignedBigInteger('diajukan_oleh')->nullable();
                $t->unsignedBigInteger('diputuskan_oleh')->nullable();
                $t->unsignedBigInteger('penerimaan_barang_id')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('po_pengajuan_lebih');
        if (Schema::hasColumn('penerimaan_barang', 'no_surat_jalan')) {
            Schema::table('penerimaan_barang', fn (Blueprint $t) => $t->dropColumn('no_surat_jalan'));
        }
    }
};
