<?php

namespace App\Modules\Master\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Usulan update item dari import supplier (MOQ, Ukuran, Halaman). Baru berlaku setelah admin menekan ACC.
 * Status: menunggu | ditolak | disetujui.
 */
class ItemUpdateUsulan extends Model
{
    protected $table = 'item_update_usulan';

    protected $fillable = ['product_id', 'supplier_id', 'moq', 'ukuran', 'hal', 'catatan', 'status',
        'diusulkan_oleh', 'diputuskan_oleh', 'diputuskan_pada', 'alasan_tolak', 'tanggal_rilis', 'bukti_path', 'bukti_nama'];

    protected $casts = ['diputuskan_pada' => 'datetime', 'tanggal_rilis' => 'date:Y-m-d'];

    public static function tersedia(): bool
    {
        static $ada = null;

        return $ada ??= \Illuminate\Support\Facades\Schema::hasTable('item_update_usulan');
    }

    /** Kolom tanggal rilis / bukti baru sudah ada di database (SQL 46)? */
    public static function buktiAktif(): bool
    {
        static $ada = null;

        return $ada ??= self::tersedia() && \Illuminate\Support\Facades\Schema::hasColumn('item_update_usulan', 'bukti_path');
    }

    /** Tanggal rilis yang ditampilkan: tanggal rilis bila ada, selain itu tanggal usulan dibuat. */
    public function tanggalTampil(): ?\Illuminate\Support\Carbon
    {
        return $this->tanggal_rilis ?? $this->created_at;
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /** ACC: MOQ masuk ke daftar MOQ, Ukuran / Halaman masuk ke Item (lalu disalin ke Master Produk). Mengembalikan false bila sudah diputuskan. */
    public function setujui(): bool
    {
        return DB::transaction(function () {
            $u = static::whereKey($this->id)->lockForUpdate()->first();
            if (! $u || $u->status !== 'menunggu') {
                return false;
            }
            if ($u->moq) {
                $m = ProductMoq::firstOrNew(['product_id' => $u->product_id, 'supplier_id' => $u->supplier_id]);
                $m->moq = $u->moq;
                if ($u->catatan !== null) { $m->catatan = $u->catatan; }
                $m->save();
            }
            $item = Item::where('product_id', $u->product_id)->first();
            if ($item) {
                if ($u->ukuran !== null && Item::ukuranAktif()) { $item->ukuran = $u->ukuran; }
                if ($u->hal) { $item->hal = $u->hal; }
                if ($item->isDirty()) { $item->save(); }
            }
            $u->update(['status' => 'disetujui', 'diputuskan_oleh' => Auth::id(), 'diputuskan_pada' => now(), 'alasan_tolak' => null]);

            return true;
        });
    }

    public function tolak(?string $alasan = null): bool
    {
        if ($this->status !== 'menunggu') {
            return false;
        }
        $alasan = trim((string) $alasan);

        return $this->update(['status' => 'ditolak', 'diputuskan_oleh' => Auth::id(), 'diputuskan_pada' => now(), 'alasan_tolak' => $alasan !== '' ? mb_substr($alasan, 0, 190) : null]);
    }
}
