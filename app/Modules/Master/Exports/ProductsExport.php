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
    /** @var array<string, array{0: string, 1: array}> alamat sel nominal => [format angka, keterangan] */
    private array $keterangan = [];

    public function __construct(private array $filter = [])
    {
    }

    public function collection()
    {
        $q = Product::rekap()->with(['hargaBatch.supplier', 'penyesuaianRows.batch', 'barisBatchTerakhir.batch.supplier', 'barisBeliBelumJual', 'suppliers']);
        foreach (['jenis', 'kategori', 'sub_kategori', 'label'] as $k) {
            if (! empty($this->filter[$k])) {
                $q->where($k, $this->filter[$k]);
            }
        }

        // urutan sama dengan tampilan Rekap (terbaru di atas)
        $data = $q->orderBy('id', 'desc')->get()->values()->map(function ($p, $i) {
            $bt       = $p->hargaBatch;
            $adaModul = Product::adalahModul($p->jenis);
            $pengali  = $bt ? ($adaModul ? $bt->pengaliModul() : $bt->pengaliLain())
                            : ($adaModul ? Product::PENGALI_MODUL : Product::PENGALI_LAINNYA);
            $isiHitung = max(1, (int) ($p->isi ?: 1));

            // Satuan Jual sama dengan Rekap: Isi 1 mengikuti satuan Supplier; Isi > 1 = Paket atau satuan yang diisi sendiri
            $sjTersimpan = trim((string) $p->satuan_jual);
            $satuanJual  = ($sjTersimpan === '' || strcasecmp($sjTersimpan, 'Satuan') === 0)
                ? ($isiHitung > 1 ? 'Paket' : ($p->satuan ?: 'Satuan'))
                : $sjTersimpan;

            $dasar    = $p->dasarHargaLogistik();
            $pengaliDasar = $dasar['batch']
                ? ($adaModul ? $dasar['batch']->pengaliModul() : $dasar['batch']->pengaliLain())
                : ($adaModul ? Product::PENGALI_MODUL : Product::PENGALI_LAINNYA);
            $normal   = $dasar['beli'] > 0 ? round((float) $dasar['beli'] * $pengaliDasar, 2) : null;
            $bulatSat = $p->harga_jual ? round((float) $p->harga_jual / $isiHitung) : null;
            $angka    = fn ($v) => $v !== null && $v !== '' && (float) $v != 0 ? (float) $v : null;

            $ket = $bt
                ? '×' . rtrim(rtrim(number_format($pengali, 4, ',', '.'), '0'), ',') . ' · bulat Rp ' . number_format($bt->pembulatan(), 0, ',', '.') . ($bt->no_ra ? ' · ' . $bt->no_ra : '')
                : 'Rumus 2024 ×' . rtrim(rtrim(number_format($pengali, 4, ',', '.'), '0'), ',');

            // baris 1-2 = judul, data mulai baris 3
            $baris = $i + 3;
            $infoBeli = $p->infoHargaBeli();
            $infoJual = $p->infoHargaJual();
            foreach ([
                'I' => ['#,##0', $infoBeli, $angka($p->harga_beli)],
                'L' => ['#,##0.00', $dasar['info'], $normal],
                'M' => ['#,##0', $infoJual, $bulatSat],
                'O' => ['#,##0', $infoJual, $angka($p->harga_jual)],
            ] as $kol => [$fmt, $info, $nilai]) {
                if ($nilai !== null) {
                    $this->keterangan[$kol . $baris] = [$fmt, $info];
                }
            }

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
                // Lokal
                $normal,
                $bulatSat,
                // Publish
                $angka($p->berat_paket),
                $angka($p->harga_jual),
                $p->isi,
                $satuanJual,
                // lainnya
                ucfirst(str_replace('_', ' ', (string) $p->role)),
                $ket,
                $bt?->supplier?->nama_supplier ?: ($p->barisBatchTerakhir?->batch?->supplier?->nama_supplier ?: $p->namaSupplierRelasi()),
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
                'NILAI HARGA BELI(Supplier)', '', '', '',
                'NILAI HARGA JUAL(biMBA Logistik)', '',
                'NILAI HARGA JUAL(biMBA Shop)', '', '', '',
                'Role', 'Keterangan (rumus)', 'Supplier'],
            ['', '', '', '', '', '', '',
                'Berat', 'Harga', 'Isi', 'Satuan',
                'Harga', 'Rounded',
                'Berat', 'Harga Jual', 'Isi', 'Satuan Jual',
                '', '', ''],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $akhir = max(3, $sheet->getHighestRow());
        // sel gabungan seperti rowspan/colspan di tabel aplikasi
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'R', 'S', 'T'] as $kol) {
            $sheet->mergeCells("{$kol}1:{$kol}2");
        }
        $sheet->mergeCells('H1:K1');
        $sheet->mergeCells('L1:M1');
        $sheet->mergeCells('N1:Q1');

        $sheet->getStyle('A1:T2')->getFont()->setBold(true);
        $sheet->getStyle('A1:T2')->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);
        $warna = ['A:G' => 'E5E7EB', 'H:K' => 'BAE6FD', 'L:M' => 'A7F3D0', 'N:Q' => 'FDE68A', 'R:T' => 'E5E7EB'];
        foreach ($warna as $rentang => $hex) {
            [$a, $b] = explode(':', $rentang);
            $sheet->getStyle("{$a}1:{$b}2")->getFill()->setFillType('solid')->getStartColor()->setRGB($hex);
        }
        $sheet->getStyle('A1:T' . $akhir)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('D1D5DB');
        $sheet->freezePane('H3');
        foreach (['I' => '#,##0', 'L' => '#,##0.00', 'M' => '#,##0', 'O' => '#,##0'] as $kol => $fmt) {
            $sheet->getStyle("{$kol}3:{$kol}{$akhir}")->getNumberFormat()->setFormatCode($fmt);
        }
        foreach ($this->keterangan as $sel => [$fmt, $info]) {
            $teks = "\nHarga {$info['tahun']}" . ($info['tahun'] === '2024' ? '' : "\nRilis {$info['rilis']}");
            $sheet->getStyle($sel)->getNumberFormat()->setFormatCode($fmt . '"' . $teks . '"');
            $sheet->getStyle($sel)->getAlignment()->setWrapText(true);
            $sheet->getRowDimension((int) preg_replace('/\D/', '', $sel))->setRowHeight(45);
        }
        if ($akhir >= 3) {
            $sheet->getStyle("A3:T{$akhir}")->getAlignment()->setVertical('top');
        }

        return [];
    }
}
