<?php

namespace App\Modules\Master\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Satu kali import: surat permohonan + data perubahan harga dari percetakan, menunggu ACC. */
class PenyesuaianHargaBatch extends Model
{
    public const MENUNGGU     = 'menunggu';
    public const MENUNGGU_JUAL = 'menunggu_jual';
    public const DIPUBLIKASI  = 'dipublikasi';
    public const DITOLAK      = 'ditolak';

    protected $table = 'penyesuaian_harga_batches';

    protected $fillable = [
        'no_ra', 'supplier_id', 'judul', 'nomor_surat', 'tanggal_surat', 'berlaku_mulai', 'catatan', 'status', 'pengali_modul', 'pengali_lain', 'pembulatan', 'harga_tambahan',
        'created_by', 'acc_beli_by', 'acc_beli_at', 'catatan_beli', 'reviewed_by', 'reviewed_at', 'catatan_review', 'published_at',
        'tanggal_acc_beli', 'tanggal_acc_jual',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'berlaku_mulai' => 'date',
        'acc_beli_at'   => 'datetime',
        'reviewed_at'   => 'datetime',
        'published_at'  => 'datetime',
        'tanggal_acc_beli' => 'date',
        'tanggal_acc_jual' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /** Singkatan supplier untuk nomor surat: "Menuju bIMBA Abadi" -> MBA, "BEJ Printing" -> BEJ. */
    public static function kodeSupplier(?string $nama): string
    {
        $kata = preg_split('/[^A-Za-z0-9]+/', trim((string) $nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        // buang badan usaha di depan nama
        while ($kata && in_array(strtoupper($kata[0]), ['PT', 'CV', 'UD', 'TOKO', 'TB', 'PD'], true) && count($kata) > 1) {
            array_shift($kata);
        }
        if (! $kata) {
            return 'SUP';
        }
        // kata pertama sudah singkatan (huruf besar semua, 2-5 huruf): pakai itu
        if (preg_match('/^[A-Z]{2,5}$/', $kata[0])) {
            return $kata[0];
        }

        return strtoupper(mb_substr(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), $kata)), 0, 4));
    }

    /**
     * Nomor surat otomatis: <urut 3 digit>/<kode supplier>/HB/<bulan romawi>/<tahun>, mis. 002/BEJ/HB/XII/2026.
     * Urutan berjalan per tahun (semua supplier), berdasarkan tahun tanggal surat. Panggil di dalam transaksi.
     */
    public static function buatNomorSurat(?int $supplierId, $tanggal = null): string
    {
        $tgl = $tanggal ? \Illuminate\Support\Carbon::parse($tanggal) : now();
        $tahun = $tgl->format('Y');
        $romawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][(int) $tgl->format('n')];

        $maks = 0;
        foreach (static::where('nomor_surat', 'like', '%/' . $tahun)->lockForUpdate()->pluck('nomor_surat') as $no) {
            if (preg_match('#^(\d+)/#', trim((string) $no), $m)) {
                $maks = max($maks, (int) $m[1]);
            }
        }

        $kode = static::kodeSupplier(optional(Supplier::find($supplierId))->nama_supplier);

        return str_pad((string) ($maks + 1), 3, '0', STR_PAD_LEFT) . '/' . $kode . '/HB/' . $romawi . '/' . $tahun;
    }

    /** Nomor RA otomatis: RA<yymmdd>-<urut harian>, mis. RA261125-01. Panggil di dalam transaksi. */
    public static function buatNoRa(): string
    {
        $awalan = 'RA' . now()->format('ymd') . '-';
        $terakhir = static::where('no_ra', 'like', $awalan . '%')->lockForUpdate()->orderByDesc('no_ra')->value('no_ra');
        $urut = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

        return $awalan . str_pad((string) $urut, 2, '0', STR_PAD_LEFT);
    }

    /** Pengali harga jual untuk Modul (diisi manual di halaman Jual; kosong = bawaan). */
    public function pengaliModul(): float
    {
        return $this->pengali_modul !== null ? (float) $this->pengali_modul : Product::PENGALI_MODUL;
    }

    /** Pengali harga jual untuk selain Modul. */
    public function pengaliLain(): float
    {
        return $this->pengali_lain !== null ? (float) $this->pengali_lain : Product::PENGALI_LAINNYA;
    }

    /** Kelipatan pembulatan harga jual (Rp). Bawaan 1.000; 0 = tanpa pembulatan. */
    public function pembulatan(): int
    {
        return $this->pembulatan === null ? 1000 : max(0, (int) $this->pembulatan);
    }

    /** Harga tambahan (Rp per satuan) yang ditambahkan setelah pengali, sebelum pembulatan. Bawaan 0. */
    public function hargaTambahan(): int
    {
        return max(0, (int) $this->harga_tambahan);
    }

    public function rows()
    {
        return $this->hasMany(PenyesuaianHarga::class, 'batch_id');
    }

    public function files()
    {
        return $this->hasMany(PenyesuaianHargaFile::class, 'batch_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Judul yang tampil: isian judul, kalau kosong otomatis dari tanggal berlaku. */
    public function namaTampil(): string
    {
        if (filled($this->judul)) {
            return $this->judul;
        }

        return 'Perubahan Harga ' . ($this->berlaku_mulai ?? $this->created_at)->translatedFormat('F Y');
    }

    /** Judul untuk tampilan: tanpa tambahan "- Dokumen awal ... | Berlaku mulai ..." (data tersimpan tidak diubah). */
    public function judulPendek(): string
    {
        return trim(preg_split('/\s*\|\s*|\s+[-–—]\s*Dokumen\b/iu', $this->namaTampil())[0]);
    }

    public function isMenunggu(): bool
    {
        return $this->status === self::MENUNGGU;
    }

    /** Beli sudah di-ACC, menunggu ACC Jual sebelum harga pindah ke Master Product. */
    public function isMenungguJual(): bool
    {
        return $this->status === self::MENUNGGU_JUAL;
    }

    /** Belum final: masih boleh diubah pengalinya, ditolak, dll. */
    public function isBelumFinal(): bool
    {
        return in_array($this->status, [self::MENUNGGU, self::MENUNGGU_JUAL], true);
    }

    /**
     * Status per tahap ('beli' | 'jual'), dibaca dari keputusan per produk. Beli dan Jual berdiri sendiri,
     * jadi penolakan di Jual tidak membuat halaman Beli terbaca "Ditolak" (dan sebaliknya).
     * @return array{kode: string, label: string, warna: string}  kode: acc | ditolak | menunggu
     */
    public function statusTahap(string $tahap): array
    {
        $jual = $tahap === 'jual';
        $nama = $jual ? 'Jual' : 'Beli';

        $acc = $jual
            ? $this->rows()->whereNotNull('diterapkan_pada')->exists()
            : $this->rows()->where(fn ($q) => $q->whereNotNull('disetujui_beli_pada')
                ->orWhere(fn ($x) => $x->whereNotNull('diterapkan_pada')->whereNotNull('harga_beli_sebelum')))->exists();

        if ($acc) {
            return ['kode' => 'acc', 'label' => "\u{2713} ACC {$nama}", 'warna' => 'bg-green-100 text-green-800'];
        }
        if ($this->status === self::DITOLAK
            || $this->rows()->whereNotNull($jual ? 'ditolak_jual_pada' : 'ditolak_beli_pada')->exists()) {
            return ['kode' => 'ditolak', 'label' => "\u{2717} {$nama} ditolak", 'warna' => 'bg-red-100 text-red-800'];
        }

        return $jual
            ? ['kode' => 'menunggu', 'label' => 'Menunggu ACC Jual', 'warna' => 'bg-blue-100 text-blue-800']
            : ['kode' => 'menunggu', 'label' => 'Menunggu ACC Beli', 'warna' => 'bg-amber-100 text-amber-800'];
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            self::MENUNGGU_JUAL => 'Menunggu ACC Jual',
            self::DIPUBLIKASI => 'Disetujui & dipublikasikan',
            self::DITOLAK     => 'Ditolak (tidak dipublikasikan)',
            default           => 'Menunggu ACC Beli',
        };
    }
}
