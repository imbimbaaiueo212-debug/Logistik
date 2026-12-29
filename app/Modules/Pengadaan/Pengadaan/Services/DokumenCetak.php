<?php

namespace App\Modules\Pengadaan\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Membuat PDF dan Excel untuk Quotation dan PO (dipakai bersama), tampilan mengikuti form kertas.
 *
 * Data ($d): judul, nomor, periode, tanggal, tanggalPanjang, kepada, dari, rujukan (opsional),
 *            baris[] (no, label, produk, satuan, qty), disetujui (bool), oleh, waktu, ttd, ttdPath.
 */
class DokumenCetak
{
    private const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public static function tanggalPanjang($tanggal): string
    {
        $c = \Carbon\Carbon::parse($tanggal);

        return $c->format('d') . ' ' . self::BULAN[(int) $c->format('n')] . ' ' . $c->format('Y');
    }

    private static function cari(array $nama): ?string
    {
        foreach ($nama as $n) {
            $f = storage_path('app/ttd/' . $n);
            if (is_file($f)) {
                return $f;
            }
        }

        return null;
    }

    /** Tanda tangan tetap (scan): storage/app/ttd/tanda-tangan.jpg */
    public static function ttdPath(): ?string
    {
        return self::cari(['tanda-tangan.jpg', 'tanda-tangan.jpeg', 'tanda-tangan.png']);
    }

    /** Logo kop (opsional): storage/app/ttd/logo.png */
    public static function logoPath(): ?string
    {
        return self::cari(['logo.png', 'logo.jpg', 'logo.jpeg']);
    }

    public static function dataUri(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $mime = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'png' ? 'image/png' : 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }

    public static function ttdDataUri(?string $path): ?string
    {
        return self::dataUri($path);
    }

    /** Tambahkan info tanda tangan ke data cetak. */
    public static function denganTtd(array $d, string $oleh, string $waktu): array
    {
        $path = self::ttdPath();

        return $d + [
            'disetujui' => true,
            'oleh'      => $oleh,
            'waktu'     => $waktu,
            'ttdPath'   => $path,
            'ttd'       => self::dataUri($path),
        ];
    }

    public static function pdf(array $d): string
    {
        $d += [
            'logo'        => self::dataUri(self::logoPath()),
            'tanggalCetak' => now()->format('d/m/Y'),
        ];

        return Pdf::loadView('pengadaan::quotation.pdf', $d)->setPaper('a4', 'landscape')->output();
    }

    public static function excel(array $d): string
    {
        $sheet = new Spreadsheet();
        $ws = $sheet->getActiveSheet();
        $ws->setTitle('Dokumen');
        $abu = 'FFEEEEEE';
        $garis = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF888888']]]];
        $tengah = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true]];

        foreach (['A' => 6, 'B' => 16, 'C' => 42, 'D' => 11, 'E' => 11, 'F' => 12, 'G' => 30] as $kol => $lebar) {
            $ws->getColumnDimension($kol)->setWidth($lebar);
        }

        // Judul
        $ws->mergeCells('A1:G1');
        $ws->setCellValue('A1', $d['judul']);
        $ws->getStyle('A1')->applyFromArray($tengah)->getFont()->setBold(true)->setSize(14);
        $ws->getRowDimension(1)->setRowHeight(26);

        // Kop kiri: logo + periode
        $ws->setCellValue('A3', 'Periode: ' . $d['periode']);
        $ws->getStyle('A3')->getFont()->setBold(true);
        $logo = self::logoPath();
        if ($logo) {
            $img = new Drawing();
            $img->setPath($logo);
            $img->setHeight(70);
            $img->setCoordinates('A4');
            $img->setWorksheet($ws);
        }

        // Kop tengah: info order
        $ws->setCellValue('C3', 'No. Order   : ' . $d['nomor']);
        $ws->setCellValue('C4', 'Tgl Order   : ' . $d['tanggalPanjang']);
        $ws->setCellValue('C5', 'Kepada      : ' . $d['kepada']);
        $ws->setCellValue('C6', 'Dari           : ' . $d['dari']);
        if (! empty($d['rujukan'])) {
            $ws->setCellValue('C7', 'Berdasarkan : ' . $d['rujukan']);
        }
        $ws->getStyle('C3:C7')->getFont()->setBold(true);

        // Kotak tanda tangan (hanya Mengetahui)
        $ws->mergeCells('F3:G3');
        $ws->setCellValue('F3', 'TANDA TANGAN');
        $ws->mergeCells('F4:G4');
        $ws->setCellValue('F4', 'Mengetahui');
        $ws->mergeCells('F5:G8');
        $ws->mergeCells('F9:G9');
        if (! empty($d['disetujui'])) {
            $tgl = ! empty($d['waktu']) ? substr($d['waktu'], 0, 10) : $d['tanggal'];
            $ws->setCellValue('F5', 'Jakarta, ' . $tgl);
            $ws->getStyle('F5')->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if (! empty($d['ttdPath'])) {
                $ttd = new Drawing();
                $ttd->setPath($d['ttdPath']);
                $ttd->setHeight(60);
                $ttd->setCoordinates('F6');
                $ttd->setOffsetX(30);
                $ttd->setWorksheet($ws);
            }
            $ws->setCellValue('F9', $d['oleh']);
            $ws->getStyle('F9')->getFont()->setBold(true);
        } else {
            $ws->setCellValue('F5', 'Menunggu persetujuan');
            $ws->getStyle('F5')->applyFromArray($tengah)->getFont()->setItalic(true)->getColor()->setARGB('FF888888');
        }
        $ws->getStyle('F3:G9')->applyFromArray($garis);
        $ws->getStyle('F3:G4')->applyFromArray($tengah)->getFont()->setBold(true);
        $ws->getStyle('F3:G4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($abu);
        $ws->getStyle('F9:G9')->applyFromArray($tengah);
        foreach ([5, 6, 7, 8] as $rr) {
            $ws->getRowDimension($rr)->setRowHeight(20);
        }

        // Tabel barang
        $h = 11;
        $ws->fromArray(['No', 'Label', 'Nama Produk', 'Jumlah', 'Satuan', 'Status', 'Keterangan'], null, 'A' . $h);
        $ws->getStyle('A' . $h . ':G' . $h)->applyFromArray($tengah)->getFont()->setBold(true);
        $ws->getStyle('A' . $h . ':G' . $h)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($abu);

        $r = $h + 1;
        foreach ($d['baris'] as $b) {
            $ws->fromArray([$b['no'], $b['label'], $b['produk'], $b['qty'], $b['satuan'], 'Order', ''], null, 'A' . $r);
            $r++;
        }
        $akhir = max($r - 1, $h + 1);
        $ws->getStyle('A' . $h . ':G' . $akhir)->applyFromArray($garis);
        $ws->getStyle('A' . ($h + 1) . ':B' . $akhir)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $ws->getStyle('D' . ($h + 1) . ':D' . $akhir)->getNumberFormat()->setFormatCode('#,##0');
        $ws->getStyle('D' . ($h + 1) . ':F' . $akhir)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $ws->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $ws->getPageSetup()->setFitToPage(true)->setFitToWidth(1)->setFitToHeight(0);
        $ws->getSheetView()->setShowGridLines(false);

        ob_start();
        (new Xlsx($sheet))->save('php://output');

        return ob_get_clean();
    }
}
