<?php

namespace App\Modules\Master\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = [
        'name',
        'code',
        'location',
        'is_freeze',   // wajib ada agar freeze/unfreeze saat Stock Opname benar-benar tersimpan
    ];

    protected $casts = [
        'is_freeze' => 'boolean',
    ];

    /** Gudang untuk transaksi harian (Distribusi, Transfer, Retur): tanpa Gudang Pabrikasi */
    public function scopeOperasional($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('code')->orWhereRaw('LOWER(code) <> ?', ['pabrikasi']);
        })->whereRaw('LOWER(name) NOT LIKE ?', ['%pabrikasi%']);
    }

    public function adalahPabrikasi(): bool
    {
        return strtolower(trim((string) $this->code)) === 'pabrikasi'
            || str_contains(strtolower((string) $this->name), 'pabrikasi');
    }

    public function adalahReject(): bool
    {
        return strtolower(trim((string) $this->code)) === 'reject'
            || str_contains(strtolower((string) $this->name), 'reject');
    }

    /** Gudang tujuan barang yang lolos Cek Pabrikasi = semua gudang selain Pabrikasi dan Reject */
    public function bisaJadiTujuanCek(): bool
    {
        return ! $this->adalahPabrikasi() && ! $this->adalahReject();
    }

    /** Akhiran SKU gudang ini = KODE gudang (huruf besar), kosong untuk Pabrikasi/Reject/tanpa kode. */
    public function jenisSku(): ?string
    {
        $kode = strtoupper(trim((string) $this->code));

        if ($kode === '' || ! $this->bisaJadiTujuanCek()) {
            return null;
        }
        return $kode;
    }

    /** SKU tampilan untuk gudang ini, mis. B1B -> B1B-JKTP (SKU polosan bila gudang tanpa akhiran). */
    public function skuUntuk(?string $sku): string
    {
        $sku = trim((string) $sku);
        $jenis = $this->jenisSku();

        if ($sku === '') {
            return '-';
        }
        return $jenis ? $sku . '-' . $jenis : $sku;
    }

    public function isFrozen()
    {
        return (bool) $this->is_freeze;
    }
}
