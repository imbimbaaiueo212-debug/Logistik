<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Cek / perbaiki No Cab unit yang kehilangan titik (1805.1 -> 18051).
 * Acuan: kolom no_cab_bimba_unit, mis. "1805.1 - Kalibata Utara".
 *
 *   php artisan unit:perbaiki-nocab           (hanya melihat, tidak mengubah)
 *   php artisan unit:perbaiki-nocab --apply   (memperbaiki)
 */
class PerbaikiNoCabUnit extends Command
{
    protected $signature = 'unit:perbaiki-nocab {--apply : Simpan perbaikan ke database}';
    protected $description = 'Cek No Cab unit kemitraan yang tidak sama dengan No Cab BiMBA Unit (titik hilang)';

    public function handle(): int
    {
        $rows = DB::table('unit_kemitraan')->whereNotNull('no_cab_bimba_unit')
            ->get(['id', 'no_cab', 'bimba_aiueo_unit', 'status_pengelolaan', 'no_cab_bimba_unit']);

        $salah = [];
        $total = 0;
        foreach ($rows as $r) {
            if (!preg_match('/^\s*(\d+(?:\.\d+)+)\s*-/', (string) $r->no_cab_bimba_unit, $m)) {
                continue; // acuan tidak bertitik -> dianggap sudah benar
            }
            $total++;
            $benar = $m[1];
            if (trim((string) $r->no_cab) === $benar) {
                continue;
            }
            // hanya yang angkanya sama (titik hilang); selisih angka dilaporkan terpisah
            $sama = ltrim(preg_replace('/\D/', '', $benar), '0') === ltrim(preg_replace('/\D/', '', (string) $r->no_cab), '0');
            $salah[] = [$r->id, $r->no_cab, $benar, $r->bimba_aiueo_unit, $r->status_pengelolaan, $sama ? 'titik hilang' : 'ANGKA BEDA'];
        }

        $this->info("Unit dengan No Cab bertitik di acuan: {$total}");
        $this->info('Tidak sama dengan No Cab di database: ' . count($salah));
        if ($salah) {
            $this->table(['id', 'no_cab (sekarang)', 'seharusnya', 'unit', 'status', 'jenis'], $salah);
        }

        if (!$this->option('apply')) {
            $this->comment('Mode lihat saja. Tambahkan --apply untuk memperbaiki (hanya baris "titik hilang").');
            return self::SUCCESS;
        }

        $n = 0;
        foreach ($salah as $s) {
            if ($s[5] !== 'titik hilang') {
                continue;
            }
            DB::table('unit_kemitraan')->where('id', $s[0])->update(['no_cab' => $s[2]]);
            $n++;
        }
        $this->info("Diperbaiki: {$n} baris.");
        return self::SUCCESS;
    }
}
