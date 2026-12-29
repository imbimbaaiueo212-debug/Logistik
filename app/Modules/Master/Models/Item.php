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
        'persetujuan', 'supplier_id', 'harga_beli_awal', 'catatan_persetujuan', 'dibuat_oleh', 'diputuskan_oleh', 'diputuskan_pada',
        'bukti_path', 'bukti_nama', 'harga_bukti', 'harga_jual_usulan', 'pengali_jual', 'pembulatan_jual',
        'ukuran',
    ];

    protected static function booted(): void
    {
        static::saved(fn (Item $i) => \App\Modules\Master\Services\ItemSync::keRekap($i));
        static::deleted(fn (Item $i) => \App\Modules\Master\Services\ItemSync::sembunyikanDariRekap($i));
    }

    /** Kolom persetujuan sudah ada di database? (supaya aplikasi tidak error sebelum SQL dijalankan) */
    public static function persetujuanAktif(): bool
    {
        static $ada = null;

        return $ada ??= \Illuminate\Support\Facades\Schema::hasColumn('items', 'persetujuan');
    }

    /** Kolom Ukuran sudah ada di database? (supaya aplikasi tidak error sebelum SQL dijalankan) */
    public static function ukuranAktif(): bool
    {
        static $ada = null;

        return $ada ??= \Illuminate\Support\Facades\Schema::hasColumn('items', 'ukuran')
            && \Illuminate\Support\Facades\Schema::hasColumn('products', 'ukuran');
    }

    /** Kolom usulan harga jual sudah ada di database? */
    public static function usulanAktif(): bool
    {
        static $ada = null;

        return $ada ??= \Illuminate\Support\Facades\Schema::hasColumn('items', 'harga_jual_usulan');
    }

    /** Kolom rumus (pengali dan pembulatan) per Item sudah ada di database? */
    public static function rumusAktif(): bool
    {
        static $ada = null;

        return $ada ??= \Illuminate\Support\Facades\Schema::hasColumn('items', 'pengali_jual');
    }

    /** Pengali yang diketik di Item (bila ada), kalau tidak null = pakai bawaan menurut Jenis. */
    public function pengaliUsulan(): ?float
    {
        return static::rumusAktif() && (float) $this->pengali_jual > 0 ? (float) $this->pengali_jual : null;
    }

    public function pembulatanUsulan(): ?int
    {
        return static::rumusAktif() && $this->pembulatan_jual !== null ? (int) $this->pembulatan_jual : null;
    }

    /** Harga jual paket hasil rumus Item ini (pengali dan pembulatan bisa diubah per Item). */
    public function jualDariRumus(float $beli, int $isi): float
    {
        $pg = $this->pengaliUsulan();

        return Product::hitungHargaJual($beli, $this->jenis, $isi, false, $pg, $pg, $this->pembulatanUsulan());
    }

    /** Item belum disetujui (menunggu / ditolak)? Hanya Item seperti ini yang harganya boleh diusulkan dari tabel. */
    public function belumDisetujui(): bool
    {
        return ($this->persetujuan ?? 'disetujui') !== 'disetujui';
    }

    /**
     * Harga jual yang ditampilkan untuk Item belum disetujui: usulan manual bila ada, kalau tidak hasil rumus dari Harga Beli usulan.
     * Mengembalikan [logistik per satuan (belum bulat), rounded per satuan, harga jual paket] atau null bila belum bisa dihitung.
     */
    public function hargaTampil(): array
    {
        $isi = max(1, (int) ($this->isi_jual ?: ($this->isi ?: 1)));
        $usulan = static::usulanAktif() && $this->harga_jual_usulan !== null ? (float) $this->harga_jual_usulan : null;
        $awal = (float) $this->harga_beli_awal;
        if ($usulan !== null) {
            return ['logistik' => $usulan / $isi, 'rounded' => $usulan / $isi, 'paket' => $usulan, 'manual' => true];
        }
        if ($awal <= 0) {
            return ['logistik' => null, 'rounded' => null, 'paket' => null, 'manual' => false];
        }
        $paket = $this->jualDariRumus($awal, $isi);
        $pg = $this->pengaliUsulan();

        return ['logistik' => $awal * Product::pengaliJual($this->jenis, false, $pg, $pg), 'rounded' => $paket / $isi, 'paket' => $paket, 'manual' => false];
    }

    /** Kolom bukti sudah ada di database? */
    public static function buktiAktif(): bool
    {
        static $ada = null;

        return $ada ??= \Illuminate\Support\Facades\Schema::hasColumn('items', 'bukti_path');
    }

    /** Tabel wadah bukti (satu bukti per Tanggal Rilis) sudah ada? */
    public static function wadahAktif(): bool
    {
        static $ada = null;

        return $ada ??= \Illuminate\Support\Facades\Schema::hasTable('item_bukti')
            && \Illuminate\Support\Facades\Schema::hasColumn('items', 'harga_bukti');
    }

    /** Semua wadah yang sudah punya bukti: ['2026-12-17' => ['path' => ..., 'nama' => ...]] */
    public static function buktiWadah(): array
    {
        if (! static::wadahAktif()) {
            return [];
        }
        $r = [];
        foreach (\Illuminate\Support\Facades\DB::table('item_bukti')->whereNotNull('bukti_path')->get(['tanggal', 'bukti_path', 'bukti_nama']) as $w) {
            $r[substr((string) $w->tanggal, 0, 10)] = ['path' => $w->bukti_path, 'nama' => $w->bukti_nama];
        }

        return $r;
    }

    /** Kunci wadah Item ini: Tanggal Rilis (kalau kosong: tanggal dibuat), format Y-m-d. */
    public function getTanggalWadahAttribute(): string
    {
        return \Carbon\Carbon::parse($this->tanggal_rilis ?: ($this->created_at ?: now()))->toDateString();
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /** Item yang belum masuk Master Produk (Rekap): produknya belum di-ACC, atau belum ada. */
    public function scopeBelumDiMaster($q)
    {
        return $q->where(fn ($w) => $w->whereNull('items.product_id')
            ->orWhereDoesntHave('produk', fn ($p) => $p->rekap()));
    }

    /** Item yang sudah ada di Master Produk (Rekap): produknya tampil di Rekap Produk Master. */
    public function scopeSudahDiMaster($q)
    {
        return $q->whereNotNull('items.product_id')->whereHas('produk', fn ($p) => $p->rekap());
    }

    public function produk()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Supplier tujuan MOQ item ini: supplier di item; bila kosong dan produknya hanya punya satu supplier, supplier itu.
     * null = tidak bisa ditentukan (belum ada supplier, atau lebih dari satu).
     */
    public function moqSupplierId(): ?int
    {
        if ($this->supplier_id) {
            return (int) $this->supplier_id;
        }
        $ids = $this->produk?->suppliers?->pluck('id')->unique()->values();

        return $ids && $ids->count() === 1 ? (int) $ids->first() : null;
    }
}
