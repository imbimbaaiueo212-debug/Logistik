<?php

namespace App\Modules\Souvenir\Models;

use Illuminate\Database\Eloquent\Model;

/** Link rahasia (tanpa login) satu stokis untuk satu periode. */
class SouvenirAkses extends Model
{
    protected $table = 'souvenir_akses';

    protected $fillable = ['periode_id', 'kode_stokis', 'token', 'pin_hash', 'aktif', 'berlaku_sampai', 'terakhir_dibuka_at', 'dibuat_oleh'];

    protected $hidden = ['pin_hash'];

    protected $casts = ['aktif' => 'boolean', 'berlaku_sampai' => 'date', 'terakhir_dibuka_at' => 'datetime'];

    public function periode()
    {
        return $this->belongsTo(SouvenirPeriode::class, 'periode_id');
    }

    public function getBerlakuAttribute(): bool
    {
        return $this->aktif && (! $this->berlaku_sampai || $this->berlaku_sampai->endOfDay()->isFuture());
    }
}
