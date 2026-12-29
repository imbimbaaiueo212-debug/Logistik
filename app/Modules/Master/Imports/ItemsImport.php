<?php

namespace App\Modules\Master\Imports;

use App\Modules\Master\Models\Category;
use App\Modules\Master\Models\Item;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import Item (tanpa harga). Kolom dikenali dari JUDUL baris 1 (urutan bebas); Label = kunci:
 * label sudah ada -> diperbarui, belum ada -> dibuat. Kolom harga di file diabaikan.
 */
class ItemsImport
{
    public int $dibuat = 0;
    public int $diperbarui = 0;
    public int $dilewati = 0;
    public array $catatan = [];

    private const JUDUL = [
        'jenis' => 'jenis', 'kategori' => 'kategori', 'subkategori' => 'sub_kategori', 'label' => 'label',
        'sku' => 'sku', 'name' => 'name', 'namaproduk' => 'name', 'nama' => 'name', 'satuan' => 'satuan',
        'satuanjual' => 'satuan_jual', 'isijual' => 'isi_jual', 'beratsatuan' => 'berat_satuan', 'beratpaket' => 'berat_paket', 'status' => 'status', 'isi' => 'isi',
        'role' => 'role', 'tanggalrilis' => 'tanggal_rilis', 'hal' => 'hal', 'lembar' => 'lembar', 'kertas' => 'kertas',
        'ukuran' => 'ukuran',
    ];

    public function jalankan($file): void
    {
        $sheet = Excel::toArray(new class {}, $file)[0] ?? [];
        $peta = [];
        foreach (($sheet[0] ?? []) as $i => $judul) {
            $j = preg_replace('/[^a-z0-9]/', '', strtolower((string) $judul));
            if (isset(self::JUDUL[$j]) && ! in_array(self::JUDUL[$j], $peta, true)) {
                $peta[$i] = self::JUDUL[$j];
            }
        }
        if (! in_array('label', $peta, true) || ! in_array('name', $peta, true)) {
            throw new \RuntimeException('Kolom "label" dan "name" tidak ditemukan di baris pertama file.');
        }

        foreach (array_slice($sheet, 1, null, true) as $n => $r) {
            $d = [];
            foreach ($peta as $i => $kol) {
                $v = $r[$i] ?? null;
                $d[$kol] = is_string($v) ? trim($v) : $v;
            }
            $label = trim((string) ($d['label'] ?? ''));
            if ($label === '' || trim((string) ($d['name'] ?? '')) === '') {
                if (array_filter($r)) { $this->lewati($n, 'label atau nama kosong'); }
                continue;
            }
            $d['label'] = $label;
            if (isset($d['tanggal_rilis'])) { $d['tanggal_rilis'] = $this->tanggal($d['tanggal_rilis']); }
            if (isset($d['role'])) {
                $role = str_replace(' ', '_', strtolower(trim((string) $d['role'])));
                $d['role'] = $role === '' ? null : $role; // role bebas; jual/tidak dijual/stock dinormalkan
            }
            foreach (['berat_satuan', 'berat_paket'] as $k) {
                if (isset($d[$k])) { $d[$k] = $d[$k] === '' ? null : (float) str_replace(',', '.', (string) $d[$k]); }
            }
            foreach (['isi', 'isi_jual', 'hal', 'lembar'] as $k) {
                if (isset($d[$k])) { $d[$k] = $d[$k] === '' ? null : (int) $d[$k]; }
            }
            foreach ($d as $k => $v) {
                if ($v === '') { $d[$k] = null; }
            }
            if (! Item::ukuranAktif()) { unset($d['ukuran']); } // kolom belum ada: SQL belum dijalankan
            if (! empty($d['kategori'])) {
                $d['kategori_id'] = Category::where('nama', $d['kategori'])->value('id');
            }
            if (empty($d['sku'])) { unset($d['sku']); }
            if (empty($d['isi_jual']) && ! empty($d['isi'])) { $d['isi_jual'] = $d['isi']; } // kolom isi_jual tidak ada di file: sama dengan isi
            if (empty($d['berat_paket']) && ! empty($d['berat_satuan']) && ! empty($d['isi_jual'] ?? $d['isi'] ?? null)) {
                $d['berat_paket'] = round($d['berat_satuan'] * ($d['isi_jual'] ?? $d['isi']), 4);
            }

            $item = Item::where('label', $label)->first();
            if ($item) {
                $item->fill($d)->save();
                $this->diperbarui++;
            } else {
                Item::create($d + ['sku' => $label]);
                $this->dibuat++;
            }
        }
    }

    private function lewati(int $n, string $alasan): void
    {
        $this->dilewati++;
        if (count($this->catatan) < 15) { $this->catatan[] = 'baris ' . ($n + 1) . ': ' . $alasan; }
    }

    private function tanggal($v): ?string
    {
        if ($v === null || $v === '') { return null; }
        try {
            if (is_numeric($v)) { return ExcelDate::excelToDateTimeObject($v)->format('Y-m-d'); }

            return \Carbon\Carbon::parse($v)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
