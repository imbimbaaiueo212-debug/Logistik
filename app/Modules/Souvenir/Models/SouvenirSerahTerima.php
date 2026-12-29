<?php

namespace App\Modules\Souvenir\Models;

use Illuminate\Database\Eloquent\Model;

class SouvenirSerahTerima extends Model
{
    protected $table = 'souvenir_serah_terimas';

    protected $fillable = [
        'periode_id', 'item_id', 'kode_stokis', 'batch', 'tgl_serah', 'qty', 'penerima', 'keterangan', 'tanda_tangan', 'foto_path', 'pic_stokis', 'via',
        'created_by', 'dibatalkan_at', 'dibatalkan_oleh', 'alasan_batal',
    ];

    protected $casts = ['tgl_serah' => 'date', 'dibatalkan_at' => 'datetime'];

    public function item()
    {
        return $this->belongsTo(SouvenirItem::class, 'item_id');
    }
}
