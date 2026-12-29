<?php

namespace App\Modules\Pengadaan\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengajuan kelebihan kiriman ke supplier. Penerimaan tanpa PO baru dibuat setelah supplier menyetujui. */
class PoPengajuanLebih extends Model
{
    protected $table = 'po_pengajuan_lebih';

    protected $fillable = [
        'purchase_order_item_id', 'qty', 'tanggal', 'no_faktur', 'no_surat_jalan', 'sumber', 'status', 'catatan',
        'diajukan_oleh', 'diputuskan_oleh', 'penerimaan_barang_id',
    ];

    protected $casts = ['qty' => 'integer', 'tanggal' => 'date'];

    public const STATUS = [
        'diajukan'  => ['Diajukan ke supplier', 'bg-yellow-500'],
        'disetujui' => ['Disetujui supplier', 'bg-blue-500'],
        'ditolak'   => ['Ditolak supplier (barang dikembalikan)', 'bg-gray-500'],
        'selesai'   => ['Sudah masuk penerimaan tanpa PO', 'bg-green-600'],
    ];

    public function item()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function labelStatus(): array
    {
        return self::STATUS[$this->status] ?? [$this->status, 'bg-gray-400'];
    }
}
