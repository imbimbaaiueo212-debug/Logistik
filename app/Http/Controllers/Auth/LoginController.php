<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Support\PerangkatTepercaya;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ]);

        $credentials = $request->only('email', 'password');

        // Maksimal 5 kali salah per menit untuk satu email + IP
        $kunci = 'login:' . Str::lower($request->input('email')) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return back()->withErrors([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam ' . RateLimiter::availableIn($kunci) . ' detik.',
            ])->withInput($request->only('email'));
        }

        // validate() hanya memeriksa password, belum membuat user login
        if (Auth::validate($credentials)) {
            RateLimiter::clear($kunci);
            $user = Auth::getLastAttempted();

            if ($user->pakaiDuaFaktor() && ! PerangkatTepercaya::dikenal($request, $user)) {
                $request->session()->regenerate();
                $request->session()->put('2fa', [
                    'id'       => $user->getKey(),
                    'remember' => $request->boolean('remember'),
                    'sampai'   => now()->addMinutes(5)->getTimestamp(),
                ]);

                return redirect()->route('2fa.challenge');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('home'));
        }

        RateLimiter::hit($kunci, 60);

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}