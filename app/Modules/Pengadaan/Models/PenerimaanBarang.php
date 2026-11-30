<?php

namespace App\Modules\Pengadaan\Models;

use Illuminate\Database\Eloquent\Model;

class PenerimaanBarang extends Model
{
    protected $table = 'penerimaan_barang';

    protected $fillable = [
        'sumber', 'no_faktur', 'tanggal', 'supplier', 'label', 'nama_barang', 'jumlah', 'keterangan', 'batal', 'kunci', 'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'batal'   => 'boolean',
        'jumlah'  => 'integer',
    ];

    public const SUMBER = ['mba' => 'Penerimaan MBA', 'majalah' => 'Penerimaan Majalah'];

    public function logs()
    {
        return $this->hasMany(PenerimaanBarangLog::class, 'penerimaan_barang_id')->latest('id');
    }

    public function logTerakhir()
    {
        return $this->hasOne(PenerimaanBarangLog::class, 'penerimaan_barang_id')->latestOfMany();
    }

    public function labelSumber(): string
    {
        return self::SUMBER[$this->sumber] ?? $this->sumber;
    }
}
