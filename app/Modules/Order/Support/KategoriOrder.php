<?php

namespace App\Modules\Order\Support;

use App\Modules\Import\Services\ShopMatcher;

/**
 * Kategori order untuk Rekap Aktual / Picking: Modul, Majalah, Kalender, Sertifikat.
 *
 * Kalender TIDAK digabung ke Modul. Status HOLD "barang belum datang" hanya berlaku
 * untuk Majalah dan Kalender; Modul, ATK, Sertifikat dan lainnya langsung PROSES.
 */
final class KategoriOrder
{
    public const MODUL      = 'Modul';
    public const MAJALAH    = 'Majalah';
    public const KALENDER   = 'Kalender';
    public const SERTIFIKAT = 'Sertifikat';

    /** Urutan kelompok saat Rekap Aktual dibuat. */
    public const SEMUA = [self::MODUL, self::MAJALAH, self::KALENDER, self::SERTIFIKAT];

    /** Kategori yang boleh berstatus HOLD (barang belum datang). */
    public const BISA_HOLD = [self::MAJALAH, self::KALENDER];

    /**
     * Tentukan kategori satu item order (JakartaXxxItem).
     * Urutan: kategori produk di Master -> deteksi Kalender lewat SKU / nama -> Modul.
     */
    public static function dari($item): string
    {
        $kategori = strtolower(trim((string) ($item->product?->kategori ?? '')));

        if (str_contains($kategori, 'kalender')) {
            return self::KALENDER;
        }
        if (str_contains($kategori, 'sertifikat')) {
            return self::SERTIFIKAT;
        }

        // Majalah: dari kategori produk di Master, atau (bila produk belum terdaftar / kategorinya kosong)
        // dari nama item yang memuat "majalah". Edisi baru TERPISAH; hanya edisi lama yang boleh ikut Modul.
        if (str_contains($kategori, 'majalah')
            || str_contains(strtolower((string) ($item->nama_produk ?? '') . ' ' . (string) ($item->label ?? '')), 'majalah')) {
            return self::majalahLama($item->sku ?? null, $item->nama_produk ?? null, $item->label ?? null)
                ? self::MODUL
                : self::MAJALAH;
        }

        // Kategori produk belum terisi / "Modul": cek apakah sebenarnya Kalender.
        if (self::itemKalender($item->sku ?? null, $item->nama_produk ?? null, $item->label ?? null)) {
            return self::KALENDER;
        }

        return self::MODUL;
    }

    private const BULAN = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6,
        'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
    ];

    /**
     * Majalah LAMA = terbitan bulan yang sudah lewat. Majalah lama sudah ada di gudang, jadi boleh digabung ke Modul.
     * Terbitan bulan ini dan yang akan datang tetap Majalah sendiri.
     *
     * Bulan terbitan dibaca dari nama item ("Majalah Edisi 164 ( Desember 2026 )", "... Januari 2027 M165DLC").
     * Bila nama tidak memuat bulan, dipakai nomor edisi terhadap acuan edisi bulan ini.
     * Tidak terbaca sama sekali = dianggap baru (tetap terpisah).
     */
    public static function majalahLama(?string $sku, ?string $nama, ?string $label = null): bool
    {
        $teks = strtolower((string) $nama . ' ' . (string) $label);
        if (preg_match('/\b(' . implode('|', array_keys(self::BULAN)) . ')\s+(20\d{2})\b/', $teks, $m)) {
            $terbit = ((int) $m[2]) * 12 + self::BULAN[$m[1]];
            $now    = now();

            return $terbit < ((int) $now->year) * 12 + (int) $now->month;
        }

        $edisi = ShopMatcher::edisiFrom($sku, $nama, $label);
        if ($edisi === null) {
            return false;
        }

        return (int) substr($edisi, 1) < self::edisiBulanIni();
    }

    /** Nomor edisi Majalah bulan ini (acuan sama dengan modul Picking / Ketersediaan Barang). */
    public static function edisiBulanIni(): int
    {
        $now     = now();
        $selisih = ($now->year - \App\Modules\Picking\Services\KetersediaanBarangService::ACUAN_TAHUN) * 12
            + ($now->month - \App\Modules\Picking\Services\KetersediaanBarangService::ACUAN_BULAN);

        return \App\Modules\Picking\Services\KetersediaanBarangService::ACUAN_EDISI + max(0, $selisih);
    }

    public static function bisaHold(?string $kategori): bool
    {
        return in_array((string) $kategori, self::BISA_HOLD, true);
    }

    private static function itemKalender(?string $sku, ?string $nama, ?string $label): bool
    {
        if (str_contains(strtolower((string) $nama . ' ' . (string) $label), 'kalender')) {
            return true;
        }

        $sku = strtoupper(trim((string) $sku));
        foreach (ShopMatcher::KALENDER_SKU_PREFIX as $prefix) {
            if ($sku !== '' && str_starts_with($sku, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
