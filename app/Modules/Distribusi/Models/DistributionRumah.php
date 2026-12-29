<?php

namespace App\Modules\Distribusi\Models;

use App\Models\User;
use App\Modules\Packing\Models\PackingRumah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ekspedisi / Distribution Order untuk DLC / EBT / INV / BSS / Logistik Aktif / Logistik Pasif. */
class DistributionRumah extends Model
{
    protected $table = 'distribution_rumah';

    protected $fillable = [
        'sumber', 'realisasi_id', 'packing_rumah_id', 'qc_outgoing_rumah_id',
        'no_pl', 'tgl_turun_pl', 'nama_unit', 'nama_barang', 'kategori_order',
        'tgl_bayar', 'jumlah_bayar', 'tgl_estimasi',
        'jenis_pengiriman', 'ekspedisi', 'service', 'pengiriman',
        'berat', 'berat_aktual', 'koli',
        'status_distribusi', 'status_pengiriman', 'tgl_pickup', 'awb', 'no_resi', 'tgl_diterima', 'penerima',
        'distribution_at', 'keterangan', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl_turun_pl'    => 'datetime',
        'tgl_bayar'       => 'datetime',
        'tgl_estimasi'    => 'datetime',
        'tgl_pickup'      => 'date',
        'tgl_diterima'    => 'date',
        'distribution_at' => 'datetime',
        'jumlah_bayar'    => 'decimal:2',
        'berat'           => 'decimal:2',
        'berat_aktual'    => 'decimal:3',
    ];

    public function packingRumah(): BelongsTo
    {
        return $this->belongsTo(PackingRumah::class, 'packing_rumah_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
