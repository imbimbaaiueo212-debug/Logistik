<?php

namespace App\Modules\Order\Models;

/**
 * Rekap Aktual untuk rumah bertabel sendiri. Subclass menentukan $table dan $headerClass.
 * Status Persiapan (tgl_terima, tgl_picking, status_persiapan, pic) disimpan di baris RA ini,
 * seperti Logistik; alur lanjutan ada di qc_outgoing_rumah, packing_rumah, distribution_rumah.
 * Relasi pickingPasif sengaja dikosongkan (supaya tidak salah menempel ke picking_pasif milik
 * JKTP yang id-nya bisa sama).
 */
abstract class RealisasiRumahBaru extends RealisasiPasif
{
    protected string $headerClass;

    public function __construct(array $attributes = [])
    {
        // jakarta_id = penghubung ke header; sisanya kolom Persiapan yang disimpan di baris RA (seperti Logistik)
        $this->mergeFillable(['jakarta_id', 'tgl_terima', 'tgl_picking', 'status_persiapan', 'pic']);
        $this->mergeCasts(['tgl_terima' => 'datetime', 'tgl_picking' => 'date']);

        parent::__construct($attributes);
    }

    public function jakartaPasif()
    {
        return $this->belongsTo($this->headerClass, 'jakarta_id');
    }

    public function pickingPasif()
    {
        return $this->hasOne(\App\Modules\Picking\Models\PickingPasif::class, 'realisasi_pasif_id')->whereRaw('1 = 0');
    }

    /** Rumah ini belum punya picking tersimpan: tanda sudah dicetak dibaca dari kolomnya sendiri. */
    public function getPickingPrintedAtAttribute()
    {
        $nilai = $this->attributes['picking_printed_at'] ?? null;

        return $nilai ? $this->asDateTime($nilai) : null;
    }
}
