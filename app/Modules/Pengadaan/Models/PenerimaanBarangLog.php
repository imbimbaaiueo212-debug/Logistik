<?php

namespace App\Modules\Pengadaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PenerimaanBarangLog extends Model
{
    protected $table = 'penerimaan_barang_log';

    protected $fillable = ['penerimaan_barang_id', 'user_id', 'perubahan', 'alasan'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
