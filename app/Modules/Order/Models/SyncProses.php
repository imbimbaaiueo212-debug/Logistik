<?php

namespace App\Modules\Order\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu kali jalan Sync Data (Jakarta / Logistik) yang dikerjakan di server, progresnya tersimpan. */
class SyncProses extends Model
{
    protected $table = 'sync_proses';

    protected $fillable = [
        'jenis', 'status', 'keadaan', 'pesan', 'gagal_berturut',
        'user_id', 'user_nama', 'kunci_sampai', 'heartbeat_at', 'mulai_at', 'selesai_at',
    ];

    protected $casts = [
        'keadaan'      => 'array',
        'kunci_sampai' => 'datetime',
        'heartbeat_at' => 'datetime',
        'mulai_at'     => 'datetime',
        'selesai_at'   => 'datetime',
    ];

    public const AKTIF = ['jalan', 'gagal'];   // masih tampil di banner (gagal = menunggu Lanjutkan)
}
