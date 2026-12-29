<?php

namespace App\Modules\Master\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Modules\Master\Models\Category;
use App\Modules\Order\Models\JakartaAktifItem;

class Product extends Model
{
    /** Harga jual otomatis = harga beli x pengali, dibulatkan ke ribuan terdekat (sisa 500 ke atas naik, di bawah 500 turun). */
    public const PENGALI_MODUL   = 1.49;  // jenis mengandung kata "modul"
    public const PENGALI_LAINNYA = 1.20;  // selain modul

    /** Produk termasuk Modul? (dari Jenis; kalau Jenis kosong boleh dianggap Modul lewat $anggapModul). */
    public static function adalahModul(?string $jenis, bool $anggapModul = false): bool
    {
        return Str::contains(strtolower(trim((string) $jenis)), 'modul')
            || ($anggapModul && trim((string) $jenis) === '');
    }

    /** Pengali harga jual menurut jenis produk (bisa diganti manual lewat $pengaliModul / $pengaliLain). */
    public static function pengaliJual(?string $jenis, bool $anggapModul = false, ?float $pengaliModul = null, ?float $pengaliLain = null): float
    {
        return self::adalahModul($jenis, $anggapModul)
            ? ($pengaliModul ?? self::PENGALI_MODUL)
            : ($pengaliLain ?? self::PENGALI_LAINNYA);
    }

    /** Harga jual satuan sebelum dibulatkan (harga asli hasil kali pengali). */
    public static function hargaJualAsli(float $hargaBeli, ?string $jenis, bool $anggapModul = false, ?float $pengaliModul = null, ?float $pengaliLain = null, int $tambahan = 0): float
    {
        // Harga jual normal = harga beli x pengali (belum dibulatkan, belum ada harga tambahan)
        return $hargaBeli * self::pengaliJual($jenis, $anggapModul, $pengaliModul, $pengaliLain);
    }

    /**
     * Harga jual otomatis dari harga beli.
     * $anggapModul: dipakai bila Jenis produk kosong dan barangnya masuk kelompok Modul.
     */
    public static function hitungHargaJual(float $hargaBeli, ?string $jenis, int $isi = 1, bool $anggapModul = false, ?float $pengaliModul = null, ?float $pengaliLain = null, ?int $pembulatan = null, int $tambahan = 0): float
    {
        // Pembulatan per SATUAN ke kelipatan $pembulatan (bawaan 1.000): 3.350 -> 3.000, 3.499 -> 3.000, 3.500 -> 4.000
        // $pembulatan = 0 -> TANPA pembulatan (harga jual = nilai normal hasil pengali)
        $step  = $pembulatan === null ? 1000 : max(0, $pembulatan);
        $asli  = self::hargaJualAsli($hargaBeli, $jenis, $anggapModul, $pengaliModul, $pengaliLain);

        if ($step === 0) {
            $satuan = round($asli, 2);
        } else {
            $satuan = round($asli / $step, 0, PHP_ROUND_HALF_UP) * $step;

            // Jaga-jaga: harga beli ada tetapi hasil bulat jadi 0 -> minimal satu kelipatan
            if ($hargaBeli > 0 && $satuan < $step) {
                $satuan = $step;
            }
        }

        // Harga tambahan (Rp per satuan) ditambahkan SETELAH pembulatan: 4.000 + 500 = 4.500
        $satuan += max(0, $tambahan);

        // Harga paket = harga satuan x isi
        return $satuan * max(1, $isi);
    }

    protected $fillable = [
        'name',
        'sku',
        'label',
        'satuan',
        'satuan_jual',
        'isi_supplier',
        'berat_satuan',
        'isi',
        'harga_beli',
        'harga_jual',
        'berat_paket',
        'status',
        'role',
        'tanggal_rilis',
        'jenis',
        'hal',
        'ukuran',
        'lembar',
        'kertas',
        'kode',
        'kategori_id',
        'sub_kategori',
        'kategori',
        'harga_jual_penyesuaian'

    ];

    /** Rekap Master Produk: sembunyikan produk yang item-nya sudah dihapus (baris & riwayatnya tetap ada). */
    public function scopeRekap($q)
    {
        static $ada = null;
        $ada ??= \Illuminate\Support\Facades\Schema::hasColumn('products', 'item_dihapus_pada');

        $q = $ada ? $q->whereNull('item_dihapus_pada') : $q;

        // produk baru yang belum di-ACC Jual belum masuk Rekap / Master Produk
        static $acc = null;
        $acc ??= \Illuminate\Support\Facades\Schema::hasColumn('products', 'belum_acc');

        return $acc ? $q->where('belum_acc', false) : $q;
    }

    /** Seperti rekap(), tetapi termasuk produk baru yang belum di-ACC (dipakai Input Manual Penyesuaian Harga). */
    public function scopeRekapTermasukBaru($q)
    {
        static $ada = null;
        $ada ??= \Illuminate\Support\Facades\Schema::hasColumn('products', 'item_dihapus_pada');

        return $ada ? $q->whereNull('item_dihapus_pada') : $q;
    }

    protected $appends = [
        'harga_beli_per_satuan',
        'harga_jual_per_satuan',
    ];

    protected $casts = [
    'harga_diubah_pada' => 'datetime',
];


    /** Nama supplier dari relasi Produk Supplier (product_supplier), dipisah koma. Pakai with('suppliers') agar tidak N+1. */
    public function namaSupplierRelasi(): string
    {
        return $this->suppliers->pluck('nama_supplier')->filter()->unique()->implode(', ');
    }

    public function suppliers()
    {
        return $this->belongsToMany(
            Supplier::class,
            'product_supplier',
            'product_id',
            'supplier_id'
        )->withPivot('price');
    }

    // ================= KETERANGAN HARGA =================

    /** Tahun + Tgl Rilis Harga Beli yang sedang berlaku (belum pernah disesuaikan = harga 2024, rilis dari Item). */
    public function infoHargaBeli(): array
    {
        $bt = $this->hargaBatch;

        // Penyesuaian terakhir hanya ACC Jual: keterangan Harga Beli mengikuti ACC Beli yang sebelumnya
        if ($bt && $this->penyesuaianRows->contains(fn ($r) => $r->batch_id == $this->harga_batch_id && ! $r->beliSudahMasuk())) {
            $bt = $this->barisBeliBelumJual
                ->concat($this->penyesuaianRows->filter(fn ($r) => $r->beliSudahMasuk()))
                ->sortByDesc('batch_id')->first()?->batch;
        }

        return $bt
            ? self::susunInfo($bt->berlaku_mulai ?? $bt->created_at, $bt->tanggal_acc_beli ?? $bt->acc_beli_at)
            : ['tahun' => '2024', 'rilis' => self::formatTanggal($this->tanggal_rilis)];
    }

    /** Sama untuk Harga Jual: baru berganti tahun setelah penyesuaian di-ACC Jual. */
    public function infoHargaJual(): array
    {
        $baris = $this->penyesuaianRows->sortByDesc('diterapkan_pada')->first();
        $bt = $baris?->batch;

        return $bt
            ? self::susunInfo($bt->berlaku_mulai ?? $bt->created_at, $bt->tanggal_acc_jual ?? $bt->published_at)
            : ['tahun' => '2024', 'rilis' => self::formatTanggal($this->tanggal_rilis)];
    }

    private static function susunInfo($berlaku, $rilis): array
    {
        return ['tahun' => \Carbon\Carbon::parse($berlaku)->format('Y'), 'rilis' => self::formatTanggal($rilis)];
    }

    private static function formatTanggal($tanggal): string
    {
        return $tanggal ? \Carbon\Carbon::parse($tanggal)->format('d/m/Y') : '-';
    }

    // ================= ACCESSORS =================

    public function getHargaBeliPerSatuanAttribute()
    {
        if ($this->harga_beli !== null && $this->isi > 0) {
            return round($this->harga_beli / $this->isi, 2);
        }
        return null;
    }

    public function getHargaJualPerSatuanAttribute()
    {
        if ($this->harga_jual !== null && $this->isi > 0) {
            return round($this->harga_jual / $this->isi, 2);
        }
        return null;
    }

   protected static function booted()
{
    static::saving(function ($product) {

        // ================= BERAT =================

        if (
            empty($product->berat_paket)
            && $product->berat_satuan
            && $product->isi
        ) {

            $product->berat_paket =
                round($product->berat_satuan * $product->isi, 3);

        }

        // ================= HARGA =================

        if (
            empty($product->harga_jual)
            && $product->harga_beli !== null
            && $product->isi > 0
        ) {

            $product->harga_jual = self::hitungHargaJual(
                (float) $product->harga_beli,
                $product->jenis,
                (int) $product->isi
            );

        }

    });
}
       public function category()
{
    return $this->belongsTo(Category::class, 'kategori_id');
}
public function jakartaAktifItems()
{
    return $this->hasMany(JakartaAktifItem::class);
}

public function penyesuaianRows()
{
    return $this->hasMany(\App\Modules\Master\Models\PenyesuaianHarga::class, 'product_id')
        ->whereNotNull('diterapkan_pada');
}

// baris penyesuaian dari batch terakhir yang mengubah harga produk ini (menyimpan harga sebelum & sesudah)
public function barisHargaTerakhir()
{
    if (! $this->harga_batch_id) {
        return null;
    }
    return $this->penyesuaianRows->firstWhere('batch_id', $this->harga_batch_id);
}

/** Baris Penyesuaian Harga terbaru yang memuat produk ini (walau batchnya belum di-ACC), untuk tahu supplier-nya. */
public function barisBatchTerakhir()
{
    return $this->hasOne(\App\Modules\Master\Models\PenyesuaianHarga::class, 'product_id')
        ->whereHas('batch', fn ($q) => $q->where('status', '!=', \App\Modules\Master\Models\PenyesuaianHargaBatch::DITOLAK))
        ->latestOfMany('id');
}

/** Baris yang sudah ACC Beli tetapi belum ACC Jual. */
public function barisBeliBelumJual()
{
    return $this->hasMany(\App\Modules\Master\Models\PenyesuaianHarga::class, 'product_id')
        ->whereNotNull('disetujui_beli_pada')
        ->whereNull('diterapkan_pada');
}

/**
 * Dasar kolom Harga (biMBA Logistik) di Rekap. Ini harga jual, jadi baru berganti setelah ACC Jual:
 * selama baru ACC Beli, tetap dihitung dari harga beli dan rumus sebelumnya.
 */
public function dasarHargaLogistik(): array
{
    $terapan = $this->penyesuaianRows->sortByDesc('batch_id')->first();
    $tunda = $this->barisBeliBelumJual
        ->filter(fn ($r) => ! $terapan || $r->batch_id > $terapan->batch_id)
        ->sortBy('batch_id')->first();

    if ($tunda) {
        return ['beli' => $tunda->harga_beli_sebelum, 'batch' => $terapan?->batch, 'info' => $this->infoHargaJual()];
    }

    // ACC Jual tanpa ACC Beli: harga jual dihitung dari harga beli penyesuaian
    if ($terapan && ! $terapan->beliSudahMasuk()) {
        return ['beli' => $terapan->harga_2026, 'batch' => $terapan->batch, 'info' => $this->infoHargaJual()];
    }

    return ['beli' => $this->harga_beli, 'batch' => $this->hargaBatch, 'info' => $this->infoHargaBeli()];
}

public function hargaBatch()
{
    return $this->belongsTo(\App\Modules\Master\Models\PenyesuaianHargaBatch::class, 'harga_batch_id');
}
}
