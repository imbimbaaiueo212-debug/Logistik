<?php

namespace App\Modules\Master\Exports;

use App\Modules\Master\Models\Item;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Export Item (tanpa harga). File ini bisa diedit lalu diimport kembali ke menu Item. */
class ItemsExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Item::orderBy('id')->get()->values()->map(fn ($p, $i) => [
            $i + 1, $p->jenis, $p->kategori, $p->sub_kategori, $p->label, $p->name, $p->satuan,
            $p->berat_satuan, $p->berat_paket, $p->status, $p->isi, $p->role,
            $p->tanggal_rilis ? \Carbon\Carbon::parse($p->tanggal_rilis)->format('Y-m-d') : null,
            $p->sku ?: $p->label, $p->satuan_jual, $p->isi_jual,
            $p->hal, $p->lembar, $p->kertas, $p->getAttributes()['ukuran'] ?? null,
        ]);
    }

    public function headings(): array
    {
        return ['no', 'jenis', 'kategori', 'sub_kategori', 'label', 'name', 'satuan',
            'berat_satuan', 'berat_paket', 'status', 'isi', 'role', 'tanggal_rilis', 'sku', 'satuan_jual', 'isi_jual', 'hal', 'lembar', 'kertas', 'ukuran'];
    }
}
