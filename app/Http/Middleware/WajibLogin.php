<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Dipasang di seluruh rute web: tanpa login hanya halaman login yang bisa dibuka. */
class WajibLogin
{
    private const BEBAS = ['/', 'login', 'login/2fa', 'logout', 'up', 'souvenir-stokis/*'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->is(...self::BEBAS)) {
            return $next($request);
        }

        if (! Auth::check()) {
            throw new AuthenticationException('Silakan login.', [], route('login'));
        }

        // Kelola user khusus admin; user lain hanya boleh ganti password sendiri
        if ($request->is('users', 'users/*') && ! Auth::user()->isAdmin()) {
            $milikSendiri = $request->is('users/' . Auth::id() . '/reset-password');
            abort_unless($milikSendiri, 403, 'Halaman ini khusus admin.');
        }

        return $next($request);
    }
}
