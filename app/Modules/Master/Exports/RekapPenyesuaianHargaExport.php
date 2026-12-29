<?php

namespace App\Modules\Master\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Rekap harga per produk per periode penyesuaian. */
class RekapPenyesuaianHargaExport implements FromArray, WithHeadings
{
    public function __construct(private array $judul, private array $rows)
    {
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->judul;
    }
}
