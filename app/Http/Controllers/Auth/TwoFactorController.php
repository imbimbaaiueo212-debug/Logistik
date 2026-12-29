<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PerangkatTepercaya;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    private const PENERBIT = 'biMBA Logistik';

    // ====================== LANGKAH KEDUA SAAT LOGIN ======================
    public function challenge(Request $request)
    {
        if (! $this->userMenunggu($request)) {
            return redirect()->route('login');
        }

        return view('auth.2fa-challenge');
    }

    public function verify(Request $request)
    {
        $user = $this->userMenunggu($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Waktu habis, silakan login ulang.']);
        }

        $request->validate(['kode' => 'required|string|max:30']);
        $this->batasi($user);

        if (! $this->pakaiKode($user, $request->input('kode'))) {
            return back()->withErrors(['kode' => 'Kode salah atau sudah dipakai.']);
        }

        $remember = $request->session()->pull('2fa')['remember'];
        RateLimiter::clear('2fa:' . $user->id);
        if ($request->boolean('percaya')) {
            PerangkatTepercaya::ingat($user->fresh());
        }
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    // ====================== PENGATURAN ======================
    public function index(Request $request)
    {
        $user   = $request->user();
        $secret = $user->pakaiDuaFaktor() ? null : $request->session()->get('2fa_secret_baru');

        return view('auth.2fa-setting', [
            'aktif'     => $user->pakaiDuaFaktor(),
            'secret'    => $secret,
            'uri'       => $secret ? Totp::uri($secret, $user->email, self::PENERBIT) : null,
            'cadangan'  => $request->session()->get('2fa_cadangan'),
            'sisa'      => count($user->two_factor_recovery_codes ?? []),
        ]);
    }

    /** Buat kunci baru (belum aktif sampai dikonfirmasi dengan kode). */
    public function mulai(Request $request)
    {
        $this->cekPassword($request);
        if (! $request->user()->pakaiDuaFaktor()) {
            $request->session()->put('2fa_secret_baru', Totp::buatSecret());
        }

        return redirect()->route('2fa.index');
    }

    public function aktifkan(Request $request)
    {
        $request->validate(['kode' => 'required|string|max:10']);
        $user   = $request->user();
        $secret = $request->session()->get('2fa_secret_baru');

        if (! $secret || $user->pakaiDuaFaktor()) {
            return redirect()->route('2fa.index');
        }

        $this->batasi($user);
        $langkah = Totp::cocok($secret, $request->input('kode'));
        if ($langkah === null) {
            return back()->withErrors(['kode' => 'Kode salah. Pastikan jam di HP otomatis/benar.']);
        }

        $user->forceFill([
            'two_factor_secret'     => $secret,
            'two_factor_enabled_at' => now(),
            'two_factor_last_step'  => $langkah,
        ])->save();
        $request->session()->forget('2fa_secret_baru');
        $this->keluarkanPerangkatLain($request, $user);

        return redirect()->route('2fa.index')
            ->with('2fa_cadangan', $this->buatCadangan($user))
            ->with('success', '2FA sudah aktif.');
    }

    public function kodeCadangan(Request $request)
    {
        $this->cekPassword($request);
        $user = $request->user();
        if (! $user->pakaiDuaFaktor()) {
            return redirect()->route('2fa.index');
        }

        return redirect()->route('2fa.index')
            ->with('2fa_cadangan', $this->buatCadangan($user))
            ->with('success', 'Kode cadangan baru dibuat. Kode lama tidak berlaku lagi.');
    }

    public function matikan(Request $request)
    {
        $this->cekPassword($request);
        $request->user()->matikanDuaFaktor();

        return redirect()->route('2fa.index')->with('success', '2FA sudah dimatikan.');
    }

    /** Admin mematikan 2FA milik user lain. */
    public function reset(User $user)
    {
        $user->matikanDuaFaktor();

        return back()->with('success', '2FA untuk ' . $user->name . ' sudah dimatikan.');
    }

    // ====================== BANTUAN ======================
    private function userMenunggu(Request $request): ?User
    {
        $data = $request->session()->get('2fa');
        if (! $data || $data['sampai'] < now()->getTimestamp()) {
            $request->session()->forget('2fa');

            return null;
        }

        $user = User::find($data['id']);

        return $user && $user->pakaiDuaFaktor() ? $user : null;
    }

    private function batasi(User $user): void
    {
        $kunci = '2fa:' . $user->id;
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'kode' => 'Terlalu banyak percobaan. Coba lagi dalam ' . RateLimiter::availableIn($kunci) . ' detik.',
            ]);
        }
        RateLimiter::hit($kunci, 60);
    }

    /** Terima kode aplikasi atau kode cadangan (sekali pakai). */
    private function pakaiKode(User $user, string $kode): bool
    {
        return DB::transaction(function () use ($user, $kode) {
            $u = User::lockForUpdate()->find($user->id);

            $langkah = Totp::cocok($u->two_factor_secret, $kode, $u->two_factor_last_step);
            if ($langkah !== null) {
                $u->forceFill(['two_factor_last_step' => $langkah])->save();

                return true;
            }

            $hash  = hash('sha256', Str::upper(trim($kode)));
            $daftar = $u->two_factor_recovery_codes ?? [];
            if (in_array($hash, $daftar, true)) {
                $u->forceFill(['two_factor_recovery_codes' => array_values(array_diff($daftar, [$hash]))])->save();

                return true;
            }

            return false;
        });
    }

    private function buatCadangan(User $user): array
    {
        $kode = [];
        for ($i = 0; $i < 8; $i++) {
            $kode[] = Str::upper(Str::random(5) . '-' . Str::random(5));
        }
        $user->forceFill([
            'two_factor_recovery_codes' => array_map(fn ($k) => hash('sha256', $k), $kode),
        ])->save();

        return $kode;
    }

    private function cekPassword(Request $request): void
    {
        $request->validate(['password' => 'required|string']);
        $this->batasi($request->user());

        if (! Hash::check($request->input('password'), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Password salah.']);
        }
        RateLimiter::clear('2fa:' . $request->user()->id);
    }

    /** Saat 2FA diaktifkan, login lama di perangkat lain (termasuk "Ingat saya") diputus. */
    private function keluarkanPerangkatLain(Request $request, User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
    }
}
