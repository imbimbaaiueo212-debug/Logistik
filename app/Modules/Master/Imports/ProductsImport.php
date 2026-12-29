<?php

namespace App\Modules\Master\Imports;

use App\Modules\Master\Models\Product;
use App\Modules\Master\Models\Category;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ProductsImport implements ToModel, WithStartRow, WithCalculatedFormulas, WithChunkReading
{
    private int $processed = 0;
    private int $imported = 0;
    private int $created = 0;
    private int $updated = 0;
    private int $skipped = 0;

    /** Posisi kolom (mulai 0) menurut judul di baris 1: ['kode' => n, 'sku' => n]. Kosong = kolom tidak ada di file. */
    private array $kolom;

    public function __construct(array $kolom = [])
    {
        $this->kolom = $kolom;
    }

    /** Baca judul kolom baris 1 supaya kolom Kode dan SKU dikenali di mana pun letaknya. */
    public static function petaKolom(string $path): array
    {
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $reader->setReadFilter(new class implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter {
                public function readCell($columnAddress, $row, $worksheetName = ''): bool
                {
                    return $row === 1;
                }
            });
            $baris = $reader->load($path)->getSheet(0)->toArray(null, false, false, false)[0] ?? [];
        } catch (\Throwable $e) {
            return [];
        }

        $peta = [];
        foreach ($baris as $i => $judul) {
            $j = preg_replace('/[^a-z0-9]/', '', strtolower((string) $judul));
            if (in_array($j, ['kode', 'kodekategori', 'kodeproduk'], true) && ! isset($peta['kode'])) {
                $peta['kode'] = (int) $i;
            } elseif (in_array($j, ['sku', 'kodesku'], true) && ! isset($peta['sku'])) {
                $peta['sku'] = (int) $i;
            }
        }

        return $peta;
    }

    public function startRow(): int
    {
        return 2;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function model(array $row)
    {
        $this->processed++;
        $excelRow = $this->startRow() + $this->processed - 1;

        if (empty(array_filter($row))) {
            $this->skipped++;
            Log::warning("SKIP - Baris {$excelRow}: Baris kosong");
            return null;
        }

        $name = trim($row[5] ?? '');
        if (empty($name)) {
            $this->skipped++;
            Log::warning("SKIP - Baris {$excelRow}: Nama produk kosong");
            return null;
        }

        try {
            // ==================== HELPER BERAT ====================
            $toKg = function ($value) {

    if ($value === null || $value === '') {
        return null;
    }

    if (is_numeric($value)) {
        return round((float)$value, 4);
    }

    $value = strtolower(trim((string)$value));

    $value = str_replace(',', '.', $value);

    $value = str_replace([
        'kg',
        'kgs',
        'kilogram'
    ], '', $value);

    $value = preg_replace('/[^0-9.]/', '', $value);

    return is_numeric($value)
        ? round((float)$value, 4)
        : null;
};

            // ==================== HELPER HARGA ====================
            $toNumber = function ($value) {

    if ($value === null || $value === '') {
        return null;
    }

    if (is_numeric($value)) {
        return (float)$value;
    }

    $value = trim((string)$value);

    $value = str_replace([
        'Rp',
        'Rp.',
        'IDR',
        ' '
    ], '', $value);

    $value = str_replace('.', '', $value);

    $value = str_replace(',', '.', $value);

    $value = preg_replace('/[^0-9.]/', '', $value);

    return is_numeric($value)
        ? (float)$value
        : null;
};

            // ==================== HELPER TANGGAL (Diperbaiki) ====================
            $parseDate = function ($value) use ($excelRow) {

    if ($value === null || $value === '') {
        return null;
    }

    try {

        // Jika berupa serial date Excel
        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject($value)
                ->format('Y-m-d');
        }

        $value = trim((string) $value);

        // Format Indonesia dd/mm/yyyy
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
            return Carbon::createFromFormat('d/m/Y', $value)
                ->format('Y-m-d');
        }

        // Format dd-mm-yyyy
        if (preg_match('/^\d{2}\-\d{2}\-\d{4}$/', $value)) {
            return Carbon::createFromFormat('d-m-Y', $value)
                ->format('Y-m-d');
        }

        // Format umum
        return Carbon::parse($value)->format('Y-m-d');

    } catch (\Throwable $e) {

        Log::warning("Tanggal gagal diparse", [
            'baris' => $excelRow,
            'raw'   => $value,
            'error' => $e->getMessage(),
        ]);

        return null;
    }
};

            // ==================== MAPPING ====================
            $jenis         = trim($row[1] ?? '');
            $kategoriNama  = trim($row[2] ?? '');
            $subKategori   = trim($row[3] ?? '');
            $label         = trim($row[4] ?? '');
            $satuan        = trim($row[6] ?? '');

            $beratSatuan   = $toKg($row[7] ?? null);
            $beratPaket    = $toKg($row[8] ?? null);

            $hargaBeli     = $toNumber($row[9] ?? null);
            $hargaJual     = $toNumber($row[10] ?? null);
            $hargaPenyesuaian = $toNumber($row[11] ?? null);

            $status        = trim($row[12] ?? '');

            $isi = is_numeric($row[13] ?? null) ? (int)$row[13] : 1;

            $role = strtolower(trim($row[14] ?? 'stock'));
            if (!in_array($role, ['jual', 'tidak_dijual', 'stock'])) {
                $role = 'stock';
            }

            // Tanggal Rilis (Pakai helper baru)
            $tanggalRilis = $parseDate($row[15] ?? null);

            // Kode dan SKU: dari kolom berjudul Kode / SKU bila ada di file
            $ambil = function (string $nama) use ($row) {
                if (! isset($this->kolom[$nama])) {
                    return null;
                }
                $v = $row[$this->kolom[$nama]] ?? null;
                if (is_float($v) && floor($v) == $v) {
                    $v = (int) $v;
                }
                $v = trim((string) $v);
                return $v === '' ? null : $v;
            };
            $kode = $ambil('kode');
            $sku  = $ambil('sku');

            // Category
            $category = null;
            if (!empty($kategoriNama)) {
                $category = Category::firstOrCreate([
                    'nama' => ucwords(strtolower($kategoriNama))
                ]);
            }

            // Label adalah kunci produk (sama dengan kode SKU dari biMBA Shop)
            if ($label === '') {
                $this->skipped++;
                Log::warning("SKIP - Baris {$excelRow}: Label kosong ({$name})");
                return null;
            }

            // ==================== SIMPAN (buat baru / perbarui berdasarkan label) ====================
            $data = [
                'name'                   => $name,
                'label'                  => $label,
                'sku'                    => $sku ?? $label,   // tanpa kolom SKU di file: SKU = label (kode SKU biMBA Shop)
                'kode'                   => $kode,
                'jenis'                  => $jenis,
                'kategori_id'            => $category?->id,
                'kategori'               => $category?->nama,
                'sub_kategori'           => $subKategori,
                'satuan'                 => $satuan,
                'berat_satuan'           => $beratSatuan,
                'berat_paket'            => $beratPaket,
                'isi'                    => $isi,
                'harga_beli'             => $hargaBeli,
                'harga_jual'             => $hargaJual,
                'harga_jual_penyesuaian' => $hargaPenyesuaian,
                'status'                 => $status,
                'role'                   => $role,
                'tanggal_rilis'          => $tanggalRilis,
            ];

            $product = Product::firstOrNew(['label' => $label]);
            $isNew   = !$product->exists;

            // Produk sudah ada: sel kosong di Excel tidak boleh menimpa data yang ada
            if (!$isNew) {
                $data = array_filter($data, fn ($v) => $v !== null && $v !== '');
            }

            // SKU yang sudah terisi tidak ditimpa label kalau file tidak membawa kolom SKU
            if (!$isNew && $sku === null && !empty($product->sku)) {
                unset($data['sku']);
            }

            $product->fill($data);
            $product->save();

            $this->imported++;
            $isNew ? $this->created++ : $this->updated++;

            Log::info("✅ BERHASIL Baris {$excelRow} | {$name}", [
                'tanggal_rilis' => $tanggalRilis,
                'berat_satuan'  => $beratSatuan,
            ]);

            // Sudah disimpan di atas; jangan biarkan Laravel Excel menyimpan lagi
            return null;

        } catch (\Exception $e) {
            $this->skipped++;
            Log::error("❌ ERROR Baris {$excelRow} - {$name}", [
                'message' => $e->getMessage()
            ]);
            return null;
        }
    }

    public function __destruct()
    {
        Log::info("=== IMPORT SELESAI ===", [
            'processed' => $this->processed,
            'imported'  => $this->imported,
            'created'   => $this->created,
            'updated'   => $this->updated,
            'skipped'   => $this->skipped,
        ]);
    }
}