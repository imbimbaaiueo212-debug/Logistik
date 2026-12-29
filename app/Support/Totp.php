<?php

namespace App\Support;

/** Kode 6 digit berbasis waktu (RFC 6238), cocok dengan Google/Microsoft Authenticator. */
class Totp
{
    private const ALFABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    public const PERIODE = 30;

    public static function buatSecret(): string
    {
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= self::ALFABET[random_int(0, 31)];
        }

        return $secret;
    }

    public static function kode(string $secret, int $langkah): string
    {
        $hmac   = hash_hmac('sha1', pack('J', $langkah), self::decode($secret), true);
        $offset = ord($hmac[19]) & 0x0F;
        $angka  = unpack('N', substr($hmac, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($angka % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Kembalikan nomor langkah bila kode benar (toleransi 30 detik), selain itu null.
     * Langkah <= $terakhir ditolak supaya satu kode tidak bisa dipakai dua kali.
     */
    public static function cocok(string $secret, string $kode, ?int $terakhir = null): ?int
    {
        $kode = preg_replace('/\s+/', '', $kode);
        if (! preg_match('/^\d{6}$/', $kode)) {
            return null;
        }

        $sekarang = intdiv(now()->getTimestamp(), self::PERIODE);
        foreach ([-1, 0, 1] as $geser) {
            $langkah = $sekarang + $geser;
            if ($langkah > (int) $terakhir && hash_equals(self::kode($secret, $langkah), $kode)) {
                return $langkah;
            }
        }

        return null;
    }

    public static function uri(string $secret, string $email, string $penerbit): string
    {
        return 'otpauth://totp/' . rawurlencode($penerbit) . ':' . rawurlencode($email)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($penerbit);
    }

    private static function decode(string $secret): string
    {
        $bit = '';
        foreach (str_split(strtoupper($secret)) as $huruf) {
            $bit .= str_pad(decbin(strpos(self::ALFABET, $huruf)), 5, '0', STR_PAD_LEFT);
        }

        $hasil = '';
        foreach (str_split($bit, 8) as $byte) {
            if (strlen($byte) === 8) {
                $hasil .= chr(bindec($byte));
            }
        }

        return $hasil;
    }
}
