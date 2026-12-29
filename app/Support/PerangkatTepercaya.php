<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * "Jangan tanya kode lagi di perangkat ini". Cookie terikat ke user, password, dan kunci 2FA:
 * otomatis tidak berlaku bila password diganti atau 2FA dimatikan/diaktifkan ulang.
 */
class PerangkatTepercaya
{
    public const HARI = 30;

    public static function ingat(User $user): void
    {
        $sampai = now()->addDays(self::HARI)->getTimestamp();

        Cookie::queue(self::nama($user), $sampai . '|' . self::tanda($user, $sampai), self::HARI * 24 * 60);
    }

    public static function dikenal(Request $request, User $user): bool
    {
        $isi = $request->cookie(self::nama($user));
        if (! is_string($isi) || substr_count($isi, '|') !== 1) {
            return false;
        }

        [$sampai, $tanda] = explode('|', $isi);

        return (int) $sampai > now()->getTimestamp()
            && hash_equals(self::tanda($user, (int) $sampai), $tanda);
    }

    private static function nama(User $user): string
    {
        return '2fa_percaya_' . $user->getKey();
    }

    private static function tanda(User $user, int $sampai): string
    {
        $data = implode('|', [$user->getKey(), $sampai, $user->password, $user->two_factor_secret]);

        return hash_hmac('sha256', $data, config('app.key'));
    }
}
