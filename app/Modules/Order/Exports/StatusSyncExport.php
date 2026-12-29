<?php

namespace App\Modules\Order\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Daftar order popup Status Sync. Isi kolom "Status Sync Baru" lalu import kembali. */
class StatusSyncExport implements FromArray, WithHeadings, WithColumnWidths
{
    public function __construct(private array $rows, private bool $denganNama = false)
    {
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        $h = ['Order ID', 'Tanggal', 'Sumber', 'Nama (billing_first_name)', 'Status biMBA Shop', 'Metode', 'Status Kasdana',
            'Status Sync Sekarang', 'Status Sync Baru', 'Bisa diubah', 'Diubah oleh', 'Waktu ubah'];
        if (! $this->denganNama) {
            unset($h[3]);
        }

        return array_values($h);
    }

    public function columnWidths(): array
    {
        $lebar = [12, 12, 10, 30, 18, 18, 16, 20, 20, 12, 20, 18];
        if (! $this->denganNama) {
            unset($lebar[3]);
        }

        return array_combine(array_slice(range('A', 'L'), 0, count($lebar)), array_values($lebar));
    }
}
