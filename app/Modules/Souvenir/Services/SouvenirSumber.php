<?php

namespace App\Modules\Souvenir\Services;

use App\Modules\OrderManual\Http\Controllers\Modul\RekapUnitAktifController;
use App\Modules\Souvenir\Models\SouvenirItem;
use App\Modules\Souvenir\Models\SouvenirPeriode;
use Illuminate\Support\Facades\DB;

/**
 * Sumber data souvenir = Rekap Unit Aktif (Unit Kemitraan x pesanan biMBA Shop), tanpa Excel.
 * Aturan siapa mendapat souvenir dan di stokis mana mengikuti halaman Rekap Unit Aktif (grup Stokis / Stokis Jakarta / Tidak Ada Order).
 */
class SouvenirSumber
{
    /** Jumlah souvenir per unit (sama dengan kolom "Qty KLD27" di export Rekap Unit Aktif). */
    public const QTY_PER_UNIT = 2;

    /** @return array{waktu:string, unit:array<int,array>, jumlah:int} */
    public function ambil(string $kelompok = 'YPAI', bool $segarkan = false): array
    {
        $kelompok = in_array($kelompok, ['YPAI', 'PUA', 'SEMUA'], true) ? $kelompok : 'YPAI';

        return app(RekapUnitAktifController::class)->daftarSouvenirStokis($kelompok, $segarkan);
    }

    /**
     * Simpan ke periode: unit baru ditambah, unit lama diperbarui (stokis, data unit).
     * Unit yang sudah punya serah terima TIDAK diubah (stokis & jumlah dikunci).
     * Unit yang tidak ada lagi di Rekap Unit Aktif dibiarkan (tidak dihapus) dan dihitung sebagai "tidak_lagi".
     *
     * @return array{baru:int, diperbarui:int, dikunci:int, tidak_lagi:int}
     */
    public function simpan(SouvenirPeriode $periode, array $unit): array
    {
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dikunci' => 0, 'tidak_lagi' => 0];

        DB::transaction(function () use ($periode, $unit, &$hasil) {
            $ada   = SouvenirItem::where('periode_id', $periode->id)->get()->keyBy('id_record');
            $dilihat = [];

            foreach ($unit as $n => $u) {
                unset($u['info']);
                $dilihat[$u['id_record']] = true;
                $isi  = $u + ['qty' => self::QTY_PER_UNIT, 'no_urut' => $n + 1];
                $item = $ada->get($u['id_record']);

                if (! $item) {
                    SouvenirItem::create($isi + ['periode_id' => $periode->id]);
                    $hasil['baru']++;
                } elseif ((int) $item->qty_diserahkan > 0) {
                    $hasil['dikunci']++;
                } else {
                    $item->update($isi);
                    $hasil['diperbarui']++;
                }
            }

            $hasil['tidak_lagi'] = $ada->keys()->filter(fn ($k) => ! isset($dilihat[$k]))->count();
        });

        return $hasil;
    }
}
