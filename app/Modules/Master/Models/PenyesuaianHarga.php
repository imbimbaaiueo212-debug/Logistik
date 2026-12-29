<?php

namespace App\Modules\Master\Models;

use Illuminate\Database\Eloquent\Model;

class PenyesuaianHarga extends Model
{
    protected $table = 'penyesuaian_harga';

    protected $fillable = [
        'batch_id', 'grup', 'no', 'nama', 'harga_2024', 'harga_2026', 'harga_2026_asli',
        'product_id', 'harga_beli_sebelum', 'harga_jual_sebelum', 'harga_jual_baru', 'harga_jual_manual', 'disetujui_beli_pada', 'diterapkan_pada', 'ditolak_beli_pada', 'ditolak_jual_pada',
    ];

    protected $casts = [
        'disetujui_beli_pada' => 'datetime',
        'diterapkan_pada' => 'datetime',
        'ditolak_beli_pada' => 'datetime',
        'ditolak_jual_pada' => 'datetime',
    ];

    public function batch()
    {
        return $this->belongsTo(PenyesuaianHargaBatch::class, 'batch_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** Status harga produk di Master Product dibanding PDF. */
    public function statusHarga(): string
    {
        if (! $this->product) {
            return 'belum_cocok';
        }

        $beli = round((float) $this->product->harga_beli);

        if ($beli === round((float) $this->harga_2026)) {
            return 'sudah_2026';
        }
        if ($beli === round((float) $this->harga_2024)) {
            return 'masih_2024';
        }

        return 'beda';
    }

    /** Harga Beli sudah masuk ke Master Product lewat ACC Beli (berdiri sendiri, tidak menunggu ACC Jual). */
    public function beliDiterapkan(): bool
    {
        return $this->disetujui_beli_pada !== null && $this->harga_beli_sebelum !== null;
    }

    /** Harga Beli baris ini sudah masuk (ACC Beli)? ACC Jual saja TIDAK mengubah Harga Beli. */
    public function beliSudahMasuk(): bool
    {
        return $this->disetujui_beli_pada !== null
            || ($this->diterapkan_pada !== null && $this->harga_beli_sebelum !== null);
    }

    /** Harga Beli produk SEBELUM diubah oleh penyesuaian ini (pembanding yang tetap terbaca setelah ACC). */
    public function hargaBeliLama(?Product $p)
    {
        if (! $p) {
            return null;
        }
        return ($this->beliSudahMasuk() && ($this->harga_beli_sebelum !== null || $this->diterapkan_pada))
            ? $this->harga_beli_sebelum
            : $p->harga_beli;
    }
}
