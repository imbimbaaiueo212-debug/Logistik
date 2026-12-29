<?php

namespace App\Modules\Master\Models;

use Illuminate\Database\Eloquent\Model;

/** Item = data produk tanpa harga. Perubahan dicerminkan ke tabel products (Rekap) lewat ItemSync. */
class Item extends Model
{
    protected $table = 'items';

    protected $fillable = [
        'product_id', 'jenis', 'kategori', 'kategori_id', 'sub_kategori', 'label', 'sku', 'name', 'satuan',
        'berat_satuan', 'berat_paket', 'isi', 'satuan_jual', 'isi_jual', 'status', 'role', 'tanggal_rilis', 'hal', 'lembar', 'kertas',
    ];

    protected static function booted(): void
    {
        static::saved(fn (Item $i) => \App\Modules\Master\Services\ItemSync::keRekap($i));
        static::deleted(fn (Item $i) => \App\Modules\Master\Services\ItemSync::sembunyikanDariRekap($i));
    }

    public function produk()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
