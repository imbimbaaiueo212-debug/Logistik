<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tiga kolom status di semua tabel header Jakarta & Logistik:
 *   status_shop    : status order di biMBA Shop, disalin APA ADANYA (tidak pernah diubah program)
 *   status_kasdana : status transaksi di Kasdana, disalin APA ADANYA (tidak pernah diubah program)
 *   status_sync    : satu-satunya status yang dihitung program (proses / selesai / menunggu / menunggu_admin / batal)
 * Serta tabel persetujuan admin: order on-hold yang dibayar wallet / cod / LICENSI dinaikkan menjadi "proses"
 * oleh admin, dengan catatan siapa dan kapan. Status di biMBA Shop sendiri TIDAK diubah.
 */
return new class extends Migration
{
    private const TABEL = [
        'jakarta_aktif', 'jakarta_pasif', 'jakarta_dlc', 'jakarta_ebt', 'jakarta_inv', 'jakarta_bss',
        'logistik_aktif', 'logistik_pasif',
    ];

    public function up(): void
    {
        foreach (self::TABEL as $t) {
            if (! Schema::hasTable($t)) {
                continue;
            }
            Schema::table($t, function (Blueprint $table) use ($t) {
                if (! Schema::hasColumn($t, 'status_shop')) {
                    $table->string('status_shop', 50)->nullable();
                }
                if (! Schema::hasColumn($t, 'status_kasdana')) {
                    $table->string('status_kasdana', 50)->nullable();
                }
                if (! Schema::hasColumn($t, 'status_sync')) {
                    $table->string('status_sync', 20)->nullable()->index();
                }
            });
        }

        if (! Schema::hasTable('status_sync_persetujuan')) {
            Schema::create('status_sync_persetujuan', function (Blueprint $table) {
                $table->id();
                $table->string('order_id', 100)->unique();      // = id_pesan di tabel header = order_id di biMBA Shop
                $table->unsignedBigInteger('oleh_id')->nullable();
                $table->string('oleh_nama')->nullable();
                $table->string('catatan')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABEL as $t) {
            if (! Schema::hasTable($t)) {
                continue;
            }
            Schema::table($t, function (Blueprint $table) use ($t) {
                foreach (['status_sync', 'status_kasdana', 'status_shop'] as $c) {
                    if (Schema::hasColumn($t, $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
        Schema::dropIfExists('status_sync_persetujuan');
    }
};
