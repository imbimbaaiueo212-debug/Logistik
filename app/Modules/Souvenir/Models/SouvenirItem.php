<?php

namespace App\Modules\Souvenir\Models;

use Illuminate\Database\Eloquent\Model;

class SouvenirItem extends Model
{
    protected $table = 'souvenir_items';

    protected $fillable = [
        'periode_id', 'no_urut', 'kode_stokis', 'nama_stokis', 'qty', 'qty_diserahkan', 'tgl_serah_terakhir',
        'id_record', 'no_cab', 'nama_unit', 'jenis_unit', 'status_unit', 'no_telp', 'alamat', 'kab_kota', 'provinsi',
    ];

    protected $casts = ['tgl_serah_terakhir' => 'date'];

    public function periode()
    {
        return $this->belongsTo(SouvenirPeriode::class, 'periode_id');
    }

    public function serahTerimas()
    {
        return $this->hasMany(SouvenirSerahTerima::class, 'item_id');
    }

    public function getSisaAttribute(): int
    {
        return max(0, (int) $this->qty - (int) $this->qty_diserahkan);
    }

    /** belum | sebagian | selesai */
    public function getStatusSerahAttribute(): string
    {
        if ((int) $this->qty_diserahkan <= 0) {
            return 'belum';
        }

        return (int) $this->qty_diserahkan >= (int) $this->qty ? 'selesai' : 'sebagian';
    }

    /** Hitung ulang qty_diserahkan dari transaksi yang tidak dibatalkan. */
    public function hitungUlang(): void
    {
        $aktif = $this->serahTerimas()->whereNull('dibatalkan_at');
        $this->qty_diserahkan = (int) (clone $aktif)->sum('qty');
        $this->tgl_serah_terakhir = (clone $aktif)->max('tgl_serah');
        $this->save();
    }
}
