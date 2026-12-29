<?php

namespace App\Modules\Pengadaan\Models;

use Illuminate\Database\Eloquent\Model;

/** Keputusan atas kelebihan kiriman pada baris PO: extra (gratis), ditagih (tambahan, ditagih supplier), atau retur. */
class PoKelebihan extends Model
{
    protected $table = 'po_kelebihan';

    protected $fillable = [
        'purchase_order_item_id', 'jenis', 'qty', 'harga', 'no_tagihan', 'nilai_tagihan', 'tgl_tagihan', 'catatan', 'diputuskan_oleh',
    ];

    protected $casts = [
        'qty'           => 'integer',
        'harga'         => 'float',
        'nilai_tagihan' => 'float',
        'tgl_tagihan'   => 'date',
    ];

    public const JENIS = ['extra' => 'Extra (gratis)', 'ditagih' => 'Tambahan ditagih', 'retur' => 'Retur'];

    public function item()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Tambahan ditagih yang belum ada nomor tagihan dari supplier. */
    public function menungguTagihan(): bool
    {
        return $this->jenis === 'ditagih' && ! $this->no_tagihan;
    }
}
