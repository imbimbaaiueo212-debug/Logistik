<?php

namespace App\Modules\Packing\Models;

use App\Models\User;
use App\Modules\Qc\Models\QcOutgoingRumah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Packing untuk DLC / EBT / INV / BSS / Logistik Aktif / Logistik Pasif. */
class PackingRumah extends Model
{
    protected $table = 'packing_rumah';

    protected $fillable = [
        'sumber', 'realisasi_id', 'qc_outgoing_rumah_id',
        'no_pl', 'tgl_turun_pl', 'nama_unit', 'pengiriman', 'service_pengiriman', 'nama_barang', 'kategori_order',
        'tgl_bayar', 'jumlah_bayar', 'tgl_estimasi',
        'berat', 'berat_aktual', 'koli', 'tgl_packing', 'status_packing', 'pic_packing', 'nama_packer',
        'packing_at', 'packing_by', 'kode_packing', 'keterangan', 'keterangan_packing', 'created_by',
    ];

    protected $casts = [
        'tgl_turun_pl' => 'datetime',
        'tgl_bayar'    => 'datetime',
        'tgl_estimasi' => 'datetime',
        'tgl_packing'  => 'date',
        'packing_at'   => 'datetime',
        'jumlah_bayar' => 'decimal:2',
        'berat'        => 'decimal:2',
        'berat_aktual' => 'decimal:3',
    ];

    public function qcOutgoingRumah(): BelongsTo
    {
        return $this->belongsTo(QcOutgoingRumah::class, 'qc_outgoing_rumah_id');
    }

    public function packingBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'packing_by');
    }

    /** Berat (gram): yang tersimpan, kalau kosong dicari di data biMBA Shop lewat No PL. */
    public function getBeratBimbashopAttribute()
    {
        if (! empty($this->berat) && $this->berat > 0) {
            return (float) $this->berat;
        }

        if (empty($this->no_pl)) {
            return null;
        }

        $order = \App\Modules\Import\Models\BimbashopOrder::where('order_id', $this->no_pl)->first();
        if (! $order) {
            return null;
        }

        $berat = $order->order_weight ?? $order->berat ?? $order->weight ?? null;
        if (is_string($berat)) {
            $berat = (float) preg_replace('/[^0-9.]/', '', $berat);
        }

        return $berat > 0 ? (float) $berat : null;
    }
}
