<?php

namespace App\Modules\Order\Support;

/**
 * Alur langkah Sync Data (logika murni, tanpa database) — sama persis dengan yang dulu dijalankan
 * oleh JavaScript di halaman Jakarta / Logistik, sekarang dipakai oleh proses latar belakang di server.
 *
 *  jakarta : mulai -> jkt -> pasif -> puw -> selesai
 *  logistik: aktif -> pasif -> selesai
 */
class SyncAlur
{
    public const JENIS = [
        'jakarta'  => ['label' => 'Sync Data Jakarta',  'langkah' => ['mulai', 'jkt', 'pasif', 'puw']],
        'logistik' => ['label' => 'Sync Data Logistik', 'langkah' => ['aktif', 'pasif']],
    ];

    private const ANGKA = ['total', 'masuk', 'sudah_ada', 'tanpa_casdana', 'belum_lengkap', 'skip_casdana', 'skip_status', 'error'];

    public static function valid(string $jenis): bool
    {
        return isset(self::JENIS[$jenis]);
    }

    public static function label(string $jenis): string
    {
        return self::JENIS[$jenis]['label'] ?? $jenis;
    }

    public static function jkt(): array
    {
        return ['total' => 0, 'masuk' => 0, 'sudah_ada' => 0, 'tanpa_casdana' => 0, 'belum_lengkap' => 0, 'skip_casdana' => 0, 'skip_status' => 0, 'contoh' => []];
    }

    public static function pasif(): array
    {
        return ['total' => 0, 'masuk' => 0, 'sudah_ada' => 0, 'tanpa_casdana' => 0, 'belum_lengkap' => 0, 'error' => 0, 'per_rumah' => [], 'contoh' => [], 'contoh_error' => []];
    }

    public static function keadaanBaru(string $jenis): array
    {
        if ($jenis === 'jakarta') {
            return ['langkah' => 'mulai', 'setelah' => null, 'batch' => 0, 'jkt' => self::jkt(), 'pasif' => self::pasif(), 'puw' => ''];
        }

        return ['langkah' => 'aktif', 'setelah' => null, 'batch' => 0, 'aktif' => self::pasif(), 'pasif' => self::pasif()];
    }

    /** Jumlahkan hasil satu batch ke total langkah itu. */
    public static function tambah(array $dst, array $src): array
    {
        foreach (self::ANGKA as $f) {
            if (array_key_exists($f, $src)) {
                $dst[$f] = ($dst[$f] ?? 0) + (int) $src[$f];
            }
        }
        if (! empty($src['contoh'])) {
            $dst['contoh'] = array_slice(array_merge($dst['contoh'] ?? [], (array) $src['contoh']), 0, 10);
        }
        if (! empty($src['contoh_error'])) {
            $dst['contoh_error'] = array_slice(array_merge($dst['contoh_error'] ?? [], (array) $src['contoh_error']), 0, 5);
        }
        if (! empty($src['per_rumah'])) {
            foreach ($src['per_rumah'] as $j => $v) {
                $dst['per_rumah'][$j] = ($dst['per_rumah'][$j] ?? 0) + (int) $v;
            }
        }

        return $dst;
    }

    /** Langkah sesudah $langkah, atau 'selesai'. */
    public static function berikut(string $jenis, string $langkah): string
    {
        $daftar = self::JENIS[$jenis]['langkah'];
        $i = array_search($langkah, $daftar, true);

        return ($i === false || ! isset($daftar[$i + 1])) ? 'selesai' : $daftar[$i + 1];
    }

    /**
     * Terapkan hasil satu langkah/batch ke keadaan, lalu tentukan langkah berikutnya.
     * $hasil = JSON dari batch: selesai (bool), terakhir (order_id terakhir), pesan (untuk puw).
     */
    public static function terapkan(string $jenis, array $k, array $hasil): array
    {
        $langkah = $k['langkah'];

        if ($langkah === 'mulai') {
            $k['langkah'] = self::berikut($jenis, 'mulai');
            $k['setelah'] = null;
            $k['batch'] = 0;

            return $k;
        }

        if ($langkah === 'puw') {
            $k['puw'] = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($hasil['pesan'] ?? 'Selesai.'))));
            $k['langkah'] = 'selesai';

            return $k;
        }

        // langkah batch: jkt / pasif / aktif
        $k['batch'] = ($k['batch'] ?? 0) + 1;
        $k[$langkah] = self::tambah($k[$langkah] ?? self::pasif(), $hasil);

        if (! empty($hasil['selesai'])) {
            $k['langkah'] = self::berikut($jenis, $langkah);
            $k['setelah'] = null;
            $k['batch'] = 0;
        } else {
            $k['setelah'] = $hasil['terakhir'] ?? null;
        }

        return $k;
    }

    /** Persen kemajuan kasar untuk bilah (batch tidak diketahui totalnya, jadi bertahap per langkah). */
    public static function persen(string $jenis, array $k): int
    {
        if (($k['langkah'] ?? '') === 'selesai') {
            return 100;
        }
        $daftar = self::JENIS[$jenis]['langkah'];
        $i = array_search($k['langkah'] ?? '', $daftar, true);
        $i = $i === false ? 0 : $i;
        $lebar = 100 / count($daftar);
        $dalam = min(0.9, ($k['batch'] ?? 0) / ($k['batch'] + 40)); // naik pelan, tidak pernah penuh sebelum langkah selesai

        return (int) min(99, round($i * $lebar + $dalam * $lebar));
    }
}
