<?php

namespace App\Modules\Import\Support;

/**
 * Aturan status sync (satu tempat, dipakai tabel Jakarta/Logistik, tombol admin, dan jalur Stokis Pasif Sragen di Rekap).
 *
 * Status biMBA Shop dan status Kasdana TIDAK PERNAH diubah program. Hanya status sync yang dihitung dari keduanya
 * (ditambah persetujuan admin untuk pembayaran di luar Kasdana):
 *
 *   batal           : Shop cancelled / failed / refunded / trash
 *   selesai         : Shop completed
 *   proses          : Shop processing / packed / shipping
 *                     ATAU Shop masih on-hold / pending / checkout-draft tetapi Kasdana SUCCESS / SETTLED
 *                     ATAU Shop masih on-hold dan admin sudah menyetujui (wallet / cod / LICENSI / bacs)
 *   menunggu_admin  : Shop on-hold, dibayar di luar Kasdana (wallet / cod / other / bacs), belum disetujui admin
 *   menunggu        : lainnya (on-hold belum dibayar, gateway tanpa Kasdana, status tak dikenal)
 *
 * Gateway (lunaz_payment_gateway) selalu wajib Kasdana SUCCESS / SETTLED, apa pun status Shop-nya.
 * Rekap Penjualan hanya menghitung status sync "proses" dan "selesai".
 */
final class StatusSync
{
    public const PROSES         = 'proses';
    public const SELESAI        = 'selesai';
    public const MENUNGGU       = 'menunggu';
    public const MENUNGGU_ADMIN = 'menunggu_admin';
    public const BATAL          = 'batal';

    /** Status sync yang masuk Rekap Penjualan. */
    public const DIHITUNG = [self::PROSES, self::SELESAI];

    public const SHOP_BATAL   = ['cancelled', 'canceled', 'failed', 'refunded', 'trash'];
    public const SHOP_SELESAI = ['completed'];
    public const SHOP_JALAN   = ['processing', 'packed', 'shipping', 'shipped'];
    public const SHOP_TAHAN   = ['on-hold', 'pending', 'checkout-draft'];

    /** Status Kasdana yang berarti sudah dibayar. */
    public const KASDANA_BAYAR = ['SUCCESS', 'SETTLED'];

    /** Metode bayar yang boleh dinaikkan admin (dibayar di luar Kasdana). other = LICENSI, wallet = DEPOSIT, cod = MANUAL. */
    public const METODE_ADMIN = ['wallet', 'cod', 'other', 'bacs'];

    public const METODE_GATEWAY = ['lunaz_payment_gateway'];

    /** Huruf kecil, tanpa awalan wc-, spasi / garis bawah menjadi strip (on_hold, "on hold", onhold -> on-hold). */
    public static function normStatus($status): string
    {
        $s = preg_replace('/^wc-/', '', strtolower(trim((string) $status)));
        $s = str_replace(['_', ' '], '-', $s);

        return $s === 'onhold' ? 'on-hold' : $s;
    }

    public static function normMetode($metode): string
    {
        return strtolower(trim((string) $metode));
    }

    public static function kasdanaBayar($statusKasdana): bool
    {
        return in_array(strtoupper(trim((string) $statusKasdana)), self::KASDANA_BAYAR, true);
    }

    /** Apakah order ini boleh dinaikkan oleh admin (untuk menampilkan tombol dan memvalidasi). */
    public static function bisaDisetujuiAdmin($statusShop, $metode, bool $kasdanaBayar): bool
    {
        return in_array(self::normStatus($statusShop), self::SHOP_TAHAN, true)
            && ! $kasdanaBayar
            && in_array(self::normMetode($metode), self::METODE_ADMIN, true);
    }

    public static function hitung($statusShop, $metode, bool $kasdanaBayar, bool|string $disetujuiAdmin): string
    {
        $st = self::normStatus($statusShop);
        $m  = self::normMetode($metode);

        if (in_array($st, self::SHOP_BATAL, true)) {
            return self::BATAL;
        }

        // gateway wajib Kasdana SUCCESS / SETTLED
        if (in_array($m, self::METODE_GATEWAY, true) && ! $kasdanaBayar) {
            return self::MENUNGGU;
        }

        if (in_array($st, self::SHOP_SELESAI, true)) {
            return self::SELESAI;
        }
        if (in_array($st, self::SHOP_JALAN, true)) {
            return self::PROSES;
        }

        if (in_array($st, self::SHOP_TAHAN, true)) {
            if ($kasdanaBayar) {
                return self::PROSES;
            }
            if (in_array($m, self::METODE_ADMIN, true)) {
                if ($disetujuiAdmin === self::BATAL) {
                    return self::BATAL; // admin memilih Cancelled
                }
                if ($disetujuiAdmin === self::SELESAI) {
                    return self::SELESAI; // admin memilih Completed
                }

                return $disetujuiAdmin ? self::PROSES : self::MENUNGGU_ADMIN;
            }
        }

        return self::MENUNGGU;
    }

    /** Label tampilan. */
    public static function label(?string $statusSync): string
    {
        return match ($statusSync) {
            self::PROSES         => 'Processing',
            self::SELESAI        => 'Completed',
            self::MENUNGGU       => 'Menunggu',
            self::MENUNGGU_ADMIN => 'Menunggu Admin',
            self::BATAL          => 'Cancelled',
            default              => '-',
        };
    }
}
