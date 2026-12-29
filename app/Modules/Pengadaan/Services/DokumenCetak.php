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

    /** Gambar kop surat di bagian paling atas dokumen: storage/app/ttd/kop.png */
    public static function kopPath(): ?string
    {
        return self::cari(['kop.png', 'kop.jpg', 'kop.jpeg']);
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
    /** Nama yang tercetak di bawah tanda tangan. */
    const NAMA_PENANDATANGAN = 'ROBIANSYAH';

    public static function denganTtd(array $d, string $oleh, string $waktu): array
    {
        $path = self::ttdPath();

        return $d + [
            'disetujui' => true,
            'oleh'      => self::NAMA_PENANDATANGAN,   // satu tanda tangan tetap, bukan nama akun yang login
            'waktu'     => $waktu,
            'ttdPath'   => $path,
            'ttd'       => self::dataUri($path),
        ];
    }

    public static function pdf(array $d): string
    {
        $d += [
            'kop'         => self::dataUri(self::kopPath()),
            'tanggalCetak' => now()->format('d/m/Y'),
        ];

        return Pdf::loadView('pengadaan::quotation.pdf', $d)->setPaper('a5', 'landscape')->output();
    }

    public static function excel(array $d): string
    {
        $sheet = new Spreadsheet();
        $ws = $sheet->getActiveSheet();
        $ws->setTitle('Dokumen');
        $abu = 'FFEEEEEE';
        $garis = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF999999']]]];
        $tengah = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]];

        foreach (['A' => 6, 'B' => 42, 'C' => 12, 'D' => 10, 'E' => 14, 'F' => 18] as $kol => $lebar) {
            $ws->getColumnDimension($kol)->setWidth($lebar);
        }

        // Kop surat di paling atas (menempati 5 baris pertama)
        $o = 0;
        $kop = self::kopPath();
        if ($kop) {
            $o = 5;
            for ($i = 1; $i <= $o; $i++) {
                $ws->getRowDimension($i)->setRowHeight(16);
            }
            $img = new Drawing();
            $img->setPath($kop);
            $img->setResizeProportional(true);
            $img->setWidth(640);
            $img->setCoordinates('A1');
            $img->setOffsetX(50);   // tengah terhadap lebar tabel (kolom A-F)
            $img->setWorksheet($ws);
        }

        $ws->setCellValue('A' . ($o + 1), $d['judul'] . ' ' . $d['nomor']);
        $ws->getStyle('A' . ($o + 1))->getFont()->setBold(true)->setSize(14);

        $ws->setCellValue('A' . ($o + 3), 'Tgl Order');
        $ws->setCellValue('B' . ($o + 3), ': ' . $d['tanggalPanjang']);
        $ws->setCellValue('A' . ($o + 4), 'Kepada');
        $ws->setCellValue('B' . ($o + 4), ': ' . $d['kepada']);
        $ws->setCellValue('A' . ($o + 5), 'Dari');
        $ws->setCellValue('B' . ($o + 5), ': ' . $d['dari']);
        $mulai = $o + 7;
        if (! empty($d['rujukan'])) {
            $ws->setCellValue('A' . ($o + 6), 'Berdasarkan');
            $ws->setCellValue('B' . ($o + 6), ': ' . $d['rujukan']);
            $mulai = $o + 8;
        }

        $ws->fromArray(['No', 'Produk', 'Label', 'Qty', 'Harga', 'Subtotal'], null, 'A' . $mulai);
        $ws->getStyle('A' . $mulai . ':F' . $mulai)->applyFromArray($tengah)->getFont()->setBold(true);
        $ws->getStyle('A' . $mulai . ':F' . $mulai)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($abu);

        $r = $mulai + 1;
        foreach ($d['baris'] as $b) {
            $ws->fromArray([$b['no'], $b['produk'], $b['label'], $b['qty'], $b['harga'], $b['subtotal']], null, 'A' . $r);
            $r++;
        }
        $ws->setCellValue('E' . $r, 'Total');
        $ws->setCellValue('F' . $r, $d['total']);
        $totalRow = $r;
        $ws->getStyle('E' . $r . ':F' . $r)->getFont()->setBold(true);

        $ws->getStyle('A' . $mulai . ':F' . $totalRow)->applyFromArray($garis);
        $ws->getStyle('A' . ($mulai + 1) . ':A' . ($totalRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $ws->getStyle('C' . ($mulai + 1) . ':C' . ($totalRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $ws->getStyle('D' . ($mulai + 1) . ':F' . $totalRow)->getNumberFormat()->setFormatCode('#,##0');

        if (! empty($d['disetujui'])) {
            $tgl = ! empty($d['waktu']) ? substr($d['waktu'], 0, 10) : $d['tanggal'];
            $r += 2;
            $ws->mergeCells('E' . $r . ':F' . $r);
            $ws->setCellValue('E' . $r, 'Jakarta, ' . $tgl);
            $ws->mergeCells('E' . ($r + 1) . ':F' . ($r + 1));
            $ws->setCellValue('E' . ($r + 1), 'Disetujui oleh,');
            if (! empty($d['ttdPath'])) {
                $ttd = new Drawing();
                $ttd->setPath($d['ttdPath']);
                $ttd->setHeight(60);
                $ttd->setCoordinates('E' . ($r + 1));   // mulai di baris "Disetujui oleh," agar menyentuh tulisan
                $ttd->setOffsetX(20);
                $ttd->setOffsetY(10);
                $ttd->setWorksheet($ws);
                $r += 4;                                // nama tepat di ujung bawah tanda tangan
            } else {
                $r += 4;
            }
            $ws->mergeCells('E' . $r . ':F' . $r);
            $ws->setCellValue('E' . $r, $d['oleh']);
            $ws->getStyle('E' . ($totalRow + 2) . ':F' . $r)->applyFromArray($tengah);
            $ws->getStyle('E' . $r)->getFont()->setBold(true);
        }

        $ws->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $ws->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A5);
        $ws->getPageSetup()->setFitToPage(true)->setFitToWidth(1)->setFitToHeight(0);
        $ws->setShowGridlines(false);

        ob_start();
        (new Xlsx($sheet))->save('php://output');

        return ob_get_clean();
    }
}
