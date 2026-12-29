<?php

namespace App\Modules\Master\Exports;

use App\Modules\Master\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export Rekap Produk: isi dan urutan kolom SAMA dengan tabel Rekap di aplikasi
 * (Supplier, Lokal, Publish, Role, Keterangan, Supplier), mengikuti filter yang sedang dipilih.
 * Hanya untuk dibaca; bukan lagi format import.
 */
class ProductsExport implements FromCollection, WithStyles, ShouldAutoSize
{
    public function __construct(private array $filter = [])
    {
    }

    public function collection()
    {
        $q = Product::rekap()->with(['hargaBatch.supplier', 'barisBatchTerakhir.batch.supplier']);
        foreach (['jenis', 'kategori', 'sub_kategori', 'label'] as $k) {
            if (! empty($this->filter[$k])) {
                $q->where($k, $this->filter[$k]);
            }
        }

        $tgl = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '';

        // urutan sama dengan tampilan Rekap (terbaru di atas)
        $data = $q->orderBy('id', 'desc')->get()->values()->map(function ($p, $i) use ($tgl) {
            $bt       = $p->hargaBatch;
            $adaModul = Product::adalahModul($p->jenis);
            $pengali  = $bt ? ($adaModul ? $bt->pengaliModul() : $bt->pengaliLain())
                            : ($adaModul ? Product::PENGALI_MODUL : Product::PENGALI_LAINNYA);
            $isiHitung = max(1, (int) ($p->isi ?: 1));

            // Tgl Rilis Supplier: ACC Beli, bila belum ada pakai Tgl Rilis Item. Publish: hanya dari ACC Jual.
            $rilisBeli = $bt ? ($bt->tanggal_acc_beli ?? $bt->acc_beli_at) : $p->tanggal_rilis;
            $rilisJual = $bt ? ($bt->tanggal_acc_jual ?? $bt->published_at) : null;

            // Satuan Jual sama dengan Rekap: Isi 1 mengikuti satuan Supplier; Isi > 1 = Paket atau satuan yang diisi sendiri
            $sjTersimpan = trim((string) $p->satuan_jual);
            $satuanJual  = ($sjTersimpan === '' || strcasecmp($sjTersimpan, 'Satuan') === 0)
                ? ($isiHitung > 1 ? 'Paket' : ($p->satuan ?: 'Satuan'))
                : $sjTersimpan;

            $normal   = $p->harga_beli !== null && $p->harga_beli > 0 ? round((float) $p->harga_beli * $pengali, 2) : null;
            $bulatSat = $p->harga_jual ? round((float) $p->harga_jual / $isiHitung) : null;
            $angka    = fn ($v) => $v !== null && $v !== '' && (float) $v != 0 ? (float) $v : null;

            $ket = $bt
                ? '×' . rtrim(rtrim(number_format($pengali, 4, ',', '.'), '0'), ',') . ' · bulat Rp ' . number_format($bt->pembulatan(), 0, ',', '.') . ($bt->no_ra ? ' · ' . $bt->no_ra : '')
                : 'Rumus 2024 ×' . rtrim(rtrim(number_format($pengali, 4, ',', '.'), '0'), ',');

            return [
                $i + 1,
                $p->jenis,
                $p->kategori,
                $p->sub_kategori,
                $p->label,
                $p->sku ?: $p->label,
                $p->name,
                // Supplier
                $angka($p->berat_satuan),
                $angka($p->harga_beli),
                $p->isi_supplier ?: 1,
                $p->satuan,
                $tgl($rilisBeli),
                // Lokal
                $angka($p->berat_paket),
                $normal,
                $bulatSat,
                $satuanJual,
                // Publish
                $angka($p->harga_jual),
                $p->isi,
                $tgl($rilisJual),
                // lainnya
                ucfirst(str_replace('_', ' ', (string) $p->role)),
                $ket,
                $bt?->supplier?->nama_supplier ?: ($p->barisBatchTerakhir?->batch?->supplier?->nama_supplier ?: ''),
            ];
        });

        // dua baris judul (kelompok + kolom) ditulis langsung di sini, bukan lewat WithHeadings, supaya letaknya pasti
        return collect(self::judul())->concat($data);
    }

    /** Dua baris judul, sama dengan tabel Rekap di aplikasi. */
    private static function judul(): array
    {
        return [
            ['No', 'Jenis', 'Kategori', 'Sub Kategori', 'Label', 'SKU', 'Nama Produk',
                'NILAI HARGA (Supplier)', '', '', '', '',
                'NILAI HARGA (biMBA Logistik)', '', '', '',
                'biMBA Shop', '', '',
                'Role', 'Keterangan (rumus)', 'Supplier'],
            ['', '', '', '', '', '', '',
                'Berat', 'Harga', 'Isi', 'Satuan', 'Tgl Rilis',
                'Berat', 'Harga', 'Rounded', 'Satuan Jual',
                'Harga Jual', 'Isi', 'Tgl Rilis',
                '', '', ''],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $akhir = max(3, $sheet->getHighestRow());
        // sel gabungan seperti rowspan/colspan di tabel aplikasi
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'T', 'U', 'V'] as $kol) {
            $sheet->mergeCells("{$kol}1:{$kol}2");
        }
        $sheet->mergeCells('H1:L1');
        $sheet->mergeCells('M1:P1');
        $sheet->mergeCells('Q1:S1');

        $sheet->getStyle('A1:V2')->getFont()->setBold(true);
        $sheet->getStyle('A1:V2')->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);
        $warna = ['A:G' => 'E5E7EB', 'H:L' => 'BAE6FD', 'M:P' => 'A7F3D0', 'Q:S' => 'FDE68A', 'T:V' => 'E5E7EB'];
        foreach ($warna as $rentang => $hex) {
            [$a, $b] = explode(':', $rentang);
            $sheet->getStyle("{$a}1:{$b}2")->getFill()->setFillType('solid')->getStartColor()->setRGB($hex);
        }
        $sheet->getStyle('A1:V' . $akhir)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('D1D5DB');
        $sheet->freezePane('H3');
        foreach (['I' => '#,##0', 'N' => '#,##0.00', 'O' => '#,##0', 'Q' => '#,##0'] as $kol => $fmt) {
            $sheet->getStyle("{$kol}3:{$kol}{$akhir}")->getNumberFormat()->setFormatCode($fmt);
        }

        return [];
    }
}
