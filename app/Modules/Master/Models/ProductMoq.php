<?php

namespace App\Modules\Master\Models;

use Illuminate\Database\Eloquent\Model;

/** MOQ (Minimum Order Quantity) dari supplier: satu baris per produk per supplier. Dipakai Logistik saat memesan ke supplier. */
class ProductMoq extends Model
{
    protected $table = 'product_moq';

    protected $fillable = ['product_id', 'supplier_id', 'moq', 'catatan'];

    public static function tersedia(): bool
    {
        static $ada = null;

        return $ada ??= \Illuminate\Support\Facades\Schema::hasTable('product_moq');
    }

    /** Semua MOQ sekali baca: [product_id => [supplier_id => moq]]. Kosong bila tabel belum ada. */
    public static function peta(): array
    {
        static $peta = null;
        if ($peta !== null) {
            return $peta;
        }
        $peta = [];
        if (self::tersedia()) {
            foreach (\Illuminate\Support\Facades\DB::table('product_moq')->get(['product_id', 'supplier_id', 'moq']) as $r) {
                $peta[$r->product_id][$r->supplier_id] = (int) $r->moq;
            }
        }

        return $peta;
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
