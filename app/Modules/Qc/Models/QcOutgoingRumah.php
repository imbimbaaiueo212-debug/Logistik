<?php

namespace App\Modules\Qc\Models;

use App\Models\User;
use App\Modules\Order\Support\SumberAlur;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** QC Outgoing untuk DLC / EBT / INV / BSS / Logistik Aktif / Logistik Pasif (satu baris per Rekap Aktual). */
class QcOutgoingRumah extends Model
{
    protected $table = 'qc_outgoing_rumah';

    protected $fillable = [
        'sumber', 'realisasi_id',
        'no_pl', 'tgl_turun_pl', 'nama_unit', 'pengiriman', 'service_pengiriman', 'nama_barang', 'kategori_order',
        'tgl_bayar', 'jumlah_bayar', 'tgl_estimasi', 'nama_stokis', 'order_weight',
        'kode_qc', 'tgl_qc', 'status_qc', 'pic_qc', 'keterangan', 'created_by',
    ];

    protected $casts = [
        'tgl_turun_pl' => 'datetime',
        'tgl_bayar'    => 'datetime',
        'tgl_estimasi' => 'datetime',
        'tgl_qc'       => 'datetime',
        'jumlah_bayar' => 'decimal:2',
        'order_weight' => 'decimal:2',
    ];

    /** Baris Rekap Aktual asal (tabel ditentukan oleh kolom sumber). */
    public function realisasi(): BelongsTo
    {
        return $this->belongsTo(SumberAlur::model($this->sumber), 'realisasi_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
