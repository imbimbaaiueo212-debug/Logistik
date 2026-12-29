<?php

namespace App\Modules\Master\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/** Satu catatan histori rumus harga jual. */
class RumusHargaLog extends Model
{
    protected $table = 'rumus_harga_log';
    public $timestamps = false;

    protected $fillable = [
        'batch_id', 'jenis', 'pengali_modul', 'pengali_lain', 'pembulatan', 'harga_tambahan',
        'sebelum', 'user_id', 'user_nama', 'catatan', 'created_at',
    ];

    protected $casts = [
        'sebelum'    => 'array',
        'created_at' => 'datetime',
    ];

    public function batch()
    {
        return $this->belongsTo(PenyesuaianHargaBatch::class, 'batch_id');
    }

    /** Catat rumus milik $batch. Tidak pernah menggagalkan proses utama (mis. migrasi belum dijalankan). */
    public static function catat(PenyesuaianHargaBatch $batch, string $jenis, ?array $sebelum = null, ?string $catatan = null): void
    {
        try {
            if (! Schema::hasTable('rumus_harga_log')) {
                return;
            }
            self::create([
                'batch_id'       => $batch->id,
                'jenis'          => $jenis,
                'pengali_modul'  => $batch->pengaliModul(),
                'pengali_lain'   => $batch->pengaliLain(),
                'pembulatan'     => $batch->pembulatan(),
                'harga_tambahan' => $batch->hargaTambahan(),
                'sebelum'        => $sebelum,
                'user_id'        => Auth::id(),
                'user_nama'      => Auth::user()->name ?? null,
                'catatan'        => $catatan,
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
