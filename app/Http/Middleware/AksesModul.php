<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Menolak (403) user yang membuka halaman modul yang bukan haknya, walau mengetik alamatnya langsung.
 * Peta alamat -> modul ada di config/akses_modul.php. Admin selalu lolos.
 * Mode di .env: AKSES_MODUL=tegakkan (bawaan) | catat | mati
 */
class AksesModul
{
    public function handle(Request $request, Closure $next)
    {
        $mode = (string) config('akses_modul.mode', 'tegakkan');
        $user = Auth::user();

        if ($mode === 'mati' || ! $user || $user->isAdmin()) {
            return $next($request);
        }

        $perlu = self::modulDiperlukan($request->path(), (array) config('akses_modul.peta', []));

        if ($perlu === null) {
            return $next($request);
        }

        $punya = $user->modules()->pluck('modules.key')->all();

        if ($user->role === 'gudang') {
            $punya = array_merge($punya, (array) config('akses_modul.modul_bawaan_gudang', []));
        }

        if (array_intersect($perlu, $punya) !== []) {
            $this->periksaSubmenu($request, $user, $perlu, $punya);

            return $next($request);
        }

        $daftar = implode(', ', array_filter($perlu, fn ($m) => $m !== '__admin__')) ?: 'admin';
        $pesan  = 'Anda tidak memiliki akses ke halaman ini. Modul yang dibutuhkan: ' . $daftar . '.';

        if ($mode === 'catat') {
            Log::warning('[AksesModul] akan ditolak: user ' . $user->id . ' ' . $request->method() . ' /' . $request->path() . ' butuh salah satu: ' . $daftar);

            return $next($request);
        }

        abort(403, $pesan);
    }

    /**
     * Batas submenu (halaman yang dicentang admin per user).
     * AKSES_SUBMENU: mati (bawaan) | catat (hanya tulis log) | tegakkan (tolak 403).
     * Hanya berlaku bila SEMUA modul yang memberi akses ke halaman ini dibatasi submenunya untuk user tsb.
     */
    private function periksaSubmenu(Request $request, $user, array $perlu, array $punya): void
    {
        $mode = (string) config('akses_modul.mode_submenu', 'mati');
        if ($mode === 'mati' || ! $request->isMethod('GET') || $request->ajax()) {
            return;
        }

        $batas  = $user->batasMenu();
        $dimiliki = array_values(array_intersect($perlu, $punya));

        foreach ($dimiliki as $modul) {
            if (! isset($batas[$modul])) {
                return; // ada modul yang akses penuh -> lolos
            }
        }

        $boleh = [];
        foreach ($dimiliki as $modul) {
            $boleh = array_merge($boleh, $batas[$modul]);
        }

        if (self::submenuDiizinkan($request->path(), $boleh)) {
            return;
        }

        if ($mode === 'catat') {
            Log::warning('[AksesSubmenu] akan ditolak: user ' . $user->id . ' GET /' . $request->path());

            return;
        }

        abort(403, 'Anda tidak memiliki akses ke menu ini.');
    }

    /** Halaman boleh dibuka bila alamatnya sama dengan, atau turunan dari, salah satu menu yang dicentang. */
    public static function submenuDiizinkan(string $path, array $menuBoleh): bool
    {
        $path = '/' . trim($path, '/');

        foreach ($menuBoleh as $menu) {
            $dasar = '/' . trim((string) parse_url($menu, PHP_URL_PATH), '/');
            if ($dasar === '/') {
                continue;
            }
            if ($path === $dasar || str_starts_with($path, $dasar . '/')) {
                return true;
            }
        }

        return false;
    }

    /** Daftar modul yang boleh membuka alamat ini (salah satu cukup), atau null bila alamat tidak dibatasi. */
    public static function modulDiperlukan(string $path, array $peta): ?array
    {
        $path = trim($path, '/');

        foreach ($peta as $aturan) {
            foreach ($aturan['pola'] as $pola) {
                $regex = '#^' . str_replace('\*', '.*', preg_quote($pola, '#')) . '$#';
                if (preg_match($regex, $path)) {
                    return $aturan['modul'];
                }
            }
        }

        return null;
    }
}
