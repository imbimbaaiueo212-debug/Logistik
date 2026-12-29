<?php

namespace App\Modules\Order\Support;

use App\Modules\Order\Models\RealisasiBss;
use App\Modules\Order\Models\RealisasiDlc;
use App\Modules\Order\Models\RealisasiEbt;
use App\Modules\Order\Models\RealisasiInv;
use App\Modules\Order\Models\RealisasiLogistikAktif;
use App\Modules\Order\Models\RealisasiLogistikPasif;

/**
 * Peta "sumber" alur Persiapan -> QC -> Packing -> Ekspedisi untuk jalur yang datanya
 * dibaca langsung dari Rekap Aktual (RA): rumah DLC/EBT/INV/BSS dan Logistik Aktif/Pasif.
 *
 * Kode sumber (huruf kecil) dipakai di alamat halaman dan disimpan di kolom `sumber`
 * tabel qc_outgoing_rumah, packing_rumah, distribution_rumah.
 * Jakarta Aktif / Jakarta Pasif (JKTP) tetap memakai tabel dan halamannya sendiri.
 */
final class SumberAlur
{
    private const PETA = [
        'dlc'            => ['label' => 'InterVio (DLC)',         'singkat' => 'DLC',      'model' => RealisasiDlc::class,          'rumah' => true],
        'ebt'            => ['label' => 'English biMBA Talk',     'singkat' => 'EBT',      'model' => RealisasiEbt::class,          'rumah' => true],
        'inv'            => ['label' => 'INV',                    'singkat' => 'INV',      'model' => RealisasiInv::class,          'rumah' => true],
        'bss'            => ['label' => 'BSS',                    'singkat' => 'BSS',      'model' => RealisasiBss::class,          'rumah' => true],
        'logistik-aktif' => ['label' => 'Logistik Aktif',         'singkat' => 'Log. Aktif', 'model' => RealisasiLogistikAktif::class, 'rumah' => false],
        'logistik-pasif' => ['label' => 'Logistik Pasif',         'singkat' => 'Log. Pasif', 'model' => RealisasiLogistikPasif::class, 'rumah' => false],
    ];

    /** @return array<int,string> */
    public static function semua(): array
    {
        return array_keys(self::PETA);
    }

    /** Hanya rumah Jakarta bertabel sendiri (dlc, ebt, inv, bss). */
    public static function rumah(): array
    {
        return array_keys(array_filter(self::PETA, fn ($p) => $p['rumah']));
    }

    public static function normal($sumber): string
    {
        return strtolower(trim((string) $sumber));
    }

    public static function valid($sumber): bool
    {
        return isset(self::PETA[self::normal($sumber)]);
    }

    /** Sumber tak dikenal = 404, jangan pernah jatuh ke sumber lain. */
    public static function pastikan($sumber): string
    {
        $s = self::normal($sumber);
        abort_unless(isset(self::PETA[$s]), 404, 'Sumber data tidak dikenal.');

        return $s;
    }

    public static function label($sumber): string
    {
        return self::PETA[self::normal($sumber)]['label'];
    }

    public static function singkat($sumber): string
    {
        return self::PETA[self::normal($sumber)]['singkat'];
    }

    /** Kelas model Rekap Aktual sumber ini. */
    public static function model($sumber): string
    {
        return self::PETA[self::normal($sumber)]['model'];
    }

    /** Daftar [kode => label singkat] untuk tab pindah sumber. */
    public static function tab(): array
    {
        $tab = [];
        foreach (self::PETA as $kode => $p) {
            $tab[$kode] = $p['singkat'];
        }

        return $tab;
    }
}
