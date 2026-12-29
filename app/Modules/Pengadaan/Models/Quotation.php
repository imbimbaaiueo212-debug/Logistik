<?php

namespace App\Modules\Pengadaan\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use HasFactory;

    protected $fillable = [
        'number', 
        'date', 
        'status', 
        'total',
        'token'
    ];

    protected $casts = [
        'date'  => 'date',
        'total' => 'decimal:2',
    ];

    // ==================== NOMOR, TOKEN, PEMILIHAN UNTUK PO ====================

    /** Nomor PR: PR + tanggal (yymmdd) + urutan hari itu, mis. PR261217-01. */
    public static function nomorBerikutnya(bool $kunci = false): string
    {
        $awalan = 'PR' . now()->format('ymd') . '-';
        $q = static::where('number', 'like', $awalan . '%');
        if ($kunci) {
            $q->lockForUpdate();
        }
        $terakhir = (int) $q->pluck('number')->map(fn ($n) => (int) substr($n, strlen($awalan)))->max();

        return $awalan . str_pad((string) ($terakhir + 1), 2, '0', STR_PAD_LEFT);
    }

    /** 6 karakter acak, tanpa huruf/angka yang mirip (0 O 1 I). */
    public static function tokenBaru(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $token = '';
        for ($i = 0; $i < 6; $i++) {
            $token .= $huruf[random_int(0, strlen($huruf) - 1)];
        }

        return $token;
    }

    /** PR yang sudah disetujui tetapi belum punya token (mis. disetujui sebelum fitur ini ada). */
    public function pastikanToken(): ?string
    {
        if ($this->status === 'approved' && ! $this->token
            && \Illuminate\Support\Facades\Schema::hasColumn('quotations', 'token')) {
            $this->update(['token' => static::tokenBaru()]);
        }

        return $this->token;
    }

    /** Sudah disetujui dan belum dijadikan PO. */
    public function scopeSiapJadiPo($q)
    {
        return $q->where('status', 'approved')->whereNotIn(
            'id',
            PurchaseOrder::whereNotNull('quotation_id')->select('quotation_id')
        );
    }

    // ==================== RELATIONSHIPS ====================

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function suppliers()
    {
        return $this->hasMany(QuotationSupplier::class);
    }

    /**
     * Semua item + harga dari supplier (paling penting)
     */
    public function supplierItems()
    {
        return $this->hasManyThrough(
            QuotationSupplierItem::class,
            QuotationSupplier::class,
            'quotation_id',          // Foreign key di QuotationSupplier
            'quotation_supplier_id', // Foreign key di QuotationSupplierItem
            'id',                    // Local key di Quotation
            'id'                     // Local key di QuotationSupplier
        );
    }

    /**
     * Helper: Ambil supplier utama (karena form kamu pakai 1 supplier)
     */
    public function supplier()
    {
        return $this->hasOne(QuotationSupplier::class)
                    ->with('supplier');
    }

    /**
     * Helper: Ambil semua item beserta harganya dalam 1 query
     */
    public function itemsWithPrice()
    {
        return $this->hasMany(QuotationItem::class)
                    ->with(['product', 'supplierItem']);
    }
}