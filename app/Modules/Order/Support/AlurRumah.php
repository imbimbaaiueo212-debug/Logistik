<?php

namespace App\Modules\Order\Support;

use App\Modules\Distribusi\Models\DistributionRumah;
use App\Modules\Packing\Models\PackingRumah;
use App\Modules\Qc\Models\QcOutgoingRumah;

/**
 * Penyambung alur Persiapan -> QC -> Packing -> Ekspedisi untuk DLC, EBT, INV, BSS,
 * Logistik Aktif dan Logistik Pasif. Tiap tahap membuat (atau memperbarui) SATU baris
 * per Rekap Aktual, jadi menyimpan ulang tidak pernah menggandakan data.
 *
 * Aturan penting: tahap berikutnya dibuat HANYA saat tahap sebelumnya benar-benar selesai
 * (Persiapan = Sudah, QC = Lolos, Packing = Selesai).
 */
final class AlurRumah
{
    /** Isi pengiriman yang BUKAN nama kurir. */
    private const BUKAN_KURIR = ['', '-', 'dikirim', 'diambil', 'lainnya', 'lain', 'belum ada kurir'];

    public static function jenisPengiriman(?string $pengiriman): string
    {
        return strtolower(trim((string) $pengiriman)) === 'diambil' ? 'diambil_sendiri' : 'ekspedisi';
    }

    /** Nama kurir dari kolom pengiriman; null bila isinya hanya "Dikirim" / "Diambil" / kosong. */
    public static function ekspedisiDari(?string $pengiriman): ?string
    {
        $p = trim((string) $pengiriman);

        return in_array(strtolower($p), self::BUKAN_KURIR, true) ? null : $p;
    }

    /** Persiapan "Sudah" -> baris QC Outgoing (status QC tetap Pending sampai petugas QC mengisi). */
    public static function buatQc(string $sumber, $ra, ?int $userId = null): QcOutgoingRumah
    {
        return QcOutgoingRumah::updateOrCreate(
            ['sumber' => $sumber, 'realisasi_id' => $ra->id],
            [
                'no_pl'              => $ra->no_pl,
                'tgl_turun_pl'       => $ra->tgl_turun_pl,
                'nama_unit'          => $ra->nama_unit,
                'pengiriman'         => $ra->pengiriman,
                'service_pengiriman' => $ra->service_pengiriman,
                'nama_barang'        => $ra->nama_barang,
                'kategori_order'     => $ra->kategori_order,
                'tgl_bayar'          => $ra->tgl_bayar,
                'jumlah_bayar'       => $ra->jumlah_bayar ?? 0,
                'tgl_estimasi'       => $ra->tgl_estimasi,
                'nama_stokis'        => $ra->nama_stokis,
                'order_weight'       => $ra->order_weight,
                'created_by'         => $userId,
            ]
        );
    }

    /** QC "Lolos" -> baris Packing (status Pending). Packing yang sudah berjalan tidak ditimpa. */
    public static function buatPacking(QcOutgoingRumah $qc, ?int $userId = null): PackingRumah
    {
        $packing = PackingRumah::firstOrNew(['sumber' => $qc->sumber, 'realisasi_id' => $qc->realisasi_id]);

        $packing->fill([
            'qc_outgoing_rumah_id' => $qc->id,
            'no_pl'                => $qc->no_pl,
            'tgl_turun_pl'         => $qc->tgl_turun_pl,
            'nama_unit'            => $qc->nama_unit,
            'pengiriman'           => $qc->pengiriman,
            'service_pengiriman'   => $qc->service_pengiriman,
            'nama_barang'          => $qc->nama_barang,
            'kategori_order'       => $qc->kategori_order,
            'tgl_bayar'            => $qc->tgl_bayar,
            'jumlah_bayar'         => $qc->jumlah_bayar ?? 0,
            'tgl_estimasi'         => $qc->tgl_estimasi,
        ]);

        if (! $packing->exists) {
            $packing->berat          = $qc->order_weight ?: null;
            $packing->status_packing = 'Pending';
            $packing->created_by     = $userId;
        }

        $packing->save();

        return $packing;
    }

    /** Packing "Selesai" -> baris Ekspedisi (belum pickup). Isian petugas Ekspedisi tidak ditimpa. */
    public static function buatDistribusi(PackingRumah $packing, ?int $userId = null): DistributionRumah
    {
        $dist = DistributionRumah::firstOrNew(['sumber' => $packing->sumber, 'realisasi_id' => $packing->realisasi_id]);

        $dist->fill([
            'packing_rumah_id'     => $packing->id,
            'qc_outgoing_rumah_id' => $packing->qc_outgoing_rumah_id,
            'no_pl'                => $packing->no_pl,
            'tgl_turun_pl'         => $packing->tgl_turun_pl,
            'nama_unit'            => $packing->nama_unit,
            'nama_barang'          => $packing->nama_barang,
            'kategori_order'       => $packing->kategori_order,
            'tgl_bayar'            => $packing->tgl_bayar,
            'jumlah_bayar'         => $packing->jumlah_bayar ?? 0,
            'tgl_estimasi'         => $packing->tgl_estimasi,
            'berat'                => $packing->berat ?: $packing->berat_bimbashop,
            'berat_aktual'         => $packing->berat_aktual,
            'koli'                 => $packing->koli,
        ]);

        if (! $dist->exists) {
            $dist->pengiriman        = $packing->pengiriman;
            $dist->jenis_pengiriman  = self::jenisPengiriman($packing->pengiriman);
            $dist->ekspedisi         = self::ekspedisiDari($packing->pengiriman);
            $dist->service           = $packing->service_pengiriman;
            $dist->status_distribusi = 'Pending';
            $dist->status_pengiriman = 'belum_pickup';
            $dist->distribution_at   = now();
            $dist->created_by        = $userId;
        }

        $dist->save();

        return $dist;
    }
}
