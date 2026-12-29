<?php

namespace App\Modules\Master\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Export MOQ, sekaligus template import: kolom sama dengan yang dibaca MoqImport. */
class MoqExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(private Collection $baris)
    {
    }

    public function collection()
    {
        return $this->baris->values();
    }

    public function headings(): array
    {
        return ['supplier', 'label', 'nama_produk', 'moq', 'ukuran', 'halaman', 'catatan'];
    }
}
