<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_approved',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_enabled_at' => 'datetime',
        ];
    }

    public function modules()
{
    return $this->belongsToMany(Module::class);
}

/**
 * Pembatasan submenu per modul: ['user' => ['/user/export'], ...]. Modul yang tidak ada di sini = semua submenu.
 * Aman bila tabel belum dibuat (mengembalikan kosong).
 */
public function batasMenu(): array
{
    if ($this->role === 'admin' || ! $this->exists) {
        return [];
    }
    try {
        return \Illuminate\Support\Facades\DB::table('user_menu_akses')->where('user_id', $this->id)->get()
            ->groupBy('modul_key')->map(fn ($r) => $r->pluck('menu_path')->values()->all())->all();
    } catch (\Throwable $e) {
        return [];
    }
}

public function hasModule(string $key): bool
{
    return $this->role === 'admin' || $this->modules()->where('key', $key)->exists();
}

public function pakaiDuaFaktor(): bool
{
    return $this->two_factor_enabled_at !== null;
}

/** Matikan 2FA dan hapus kuncinya (dipakai user sendiri, admin, dan perintah 2fa:reset). */
public function matikanDuaFaktor(): void
{
    $this->forceFill([
        'two_factor_secret'         => null,
        'two_factor_recovery_codes' => null,
        'two_factor_enabled_at'     => null,
        'two_factor_last_step'      => null,
    ])->save();
}

public function isAdmin(): bool
{
    return $this->role === 'admin';
}
}
