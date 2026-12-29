<?php

namespace App\Modules\Souvenir\Exports;

use App\Modules\Souvenir\Models\SouvenirItem;
use App\Modules\Souvenir\Models\SouvenirPeriode;
use App\Modules\Souvenir\Models\SouvenirSerahTerima;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

/** 3 sheet: Rekap Stokis, Detail Unit, Riwayat Serah Terima. */
class SouvenirExport implements WithMultipleSheets
{
    public function __construct(private SouvenirPeriode $periode)
    {
    }

    public function sheets(): array
    {
        $p = $this->periode->id;

        $rekap = [['Kode Stokis', 'Nama Stokis', 'Jumlah Unit', 'Souvenir', 'Diserahkan', 'Sisa', 'Unit Selesai']];
        SouvenirItem::where('periode_id', $p)
            ->selectRaw('kode_stokis, MAX(nama_stokis) n, COUNT(*) u, SUM(qty) q, SUM(qty_diserahkan) d, SUM(CASE WHEN qty_diserahkan >= qty THEN 1 ELSE 0 END) s')
            ->groupBy('kode_stokis')->orderBy('n')->get()
            ->each(function ($r) use (&$rekap) {
                $rekap[] = [$r->kode_stokis, $r->n, (int) $r->u, (int) $r->q, (int) $r->d, (int) $r->q - (int) $r->d, (int) $r->s];
            });

        $detail = [['No', 'Kode Stokis', 'Nama Stokis', 'ID Record', 'No Cab', 'Unit', 'Jenis', 'No Telp', 'Alamat', 'Kab/Kota', 'Provinsi', 'Souvenir', 'Diserahkan', 'Sisa', 'Status', 'Serah Terakhir']];
        $no = 0;
        SouvenirItem::where('periode_id', $p)->orderBy('nama_stokis')->orderBy('nama_unit')->get()->each(function ($i) use (&$detail, &$no) {
            $detail[] = [++$no, $i->kode_stokis, $i->nama_stokis, $i->id_record, (string) $i->no_cab, $i->nama_unit, $i->jenis_unit, $i->no_telp,
                $i->alamat, $i->kab_kota, $i->provinsi, $i->qty, $i->qty_diserahkan, $i->sisa, ucfirst($i->status_serah),
                optional($i->tgl_serah_terakhir)->format('d/m/Y')];
        });

        $riwayat = [['Tanggal', 'Stokis', 'No Cab', 'Unit', 'Jumlah', 'Penerima', 'Keterangan', 'Tanda Tangan', 'Status', 'Dibatalkan', 'Alasan Batal']];
        SouvenirSerahTerima::where('periode_id', $p)->with('item')->orderBy('id')->get()->each(function ($t) use (&$riwayat) {
            $riwayat[] = [$t->tgl_serah->format('d/m/Y'), $t->item->nama_stokis, (string) $t->item->no_cab, $t->item->nama_unit, $t->qty, $t->penerima,
                $t->keterangan, $t->tanda_tangan ? 'Ada' : 'Tidak', $t->dibatalkan_at ? 'Batal' : 'Sah', optional($t->dibatalkan_at)->format('d/m/Y H:i'), $t->alasan_batal];
        });

        return [
            $this->sheet('Rekap Stokis', $rekap),
            $this->sheet('Detail Unit', $detail),
            $this->sheet('Riwayat Serah Terima', $riwayat),
        ];
    }

    private function sheet(string $judul, array $baris)
    {
        return new class($judul, $baris) implements FromArray, WithTitle, ShouldAutoSize {
            public function __construct(private string $judul, private array $baris)
            {
            }

            public function array(): array
            {
                return $this->baris;
            }

            public function title(): string
            {
                return $this->judul;
            }
        };
    }
}
