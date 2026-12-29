<?php

namespace App\Modules\Pengadaan\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Baca file Excel rekap penerimaan: sheet "Penerimaan MBA" (termasuk yang dipecah per bulan,
 * mis. "Penerimaan MBA Jan 26") dan "Penerimaan Majalah".
 * Sheet lain (Produk, TOTAL TERIMA, SALDO AKHIR, dll) TIDAK dibaca, jadi data produk tidak ikut masuk;
 * saldo dihitung aplikasi dari data penerimaan.
 */
class PenerimaanImporter
{
    /** @return array{sheet: array<string, array{sumber:string,baru:int,dobel:int,kosong:int,luar:int}>, total_baru:int} */
    public function import(string $path, ?int $userId, ?int $tahun = null): array
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            throw new \RuntimeException('Pembaca Excel belum terpasang (paket maatwebsite/excel / phpoffice/phpspreadsheet).');
        }

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);

            // Peta sheet yang dibaca: nama sheet => sumber
            $peta = [];
            foreach ($reader->listWorksheetNames($path) as $nama) {
                $n = strtolower(preg_replace('/\s+/', ' ', trim($nama)));
                if ($n === 'penerimaan mba' || preg_match('/^penerimaan mba [a-z]+( \d{2,4})?$/', $n)) {
                    $peta[$nama] = 'mba';
                } elseif (preg_match('/^penerimaan (majalah|bej)( printing)?( [a-z]+)?( \d{2,4})?$/', $n)) {   // Majalah = BEJ Printing
                    $peta[$nama] = 'majalah';
                }
            }
            if (! $peta) {
                throw new \RuntimeException('Sheet "Penerimaan MBA" (atau "Penerimaan MBA Jan 26" dst) atau "Penerimaan Majalah" / "Penerimaan BEJ" tidak ditemukan di file ini.');
            }

            $reader->setLoadSheetsOnly(array_keys($peta));
            $buku = $reader->load($path);
            $data = [];
            foreach ($peta as $nama => $sumber) {
                $data[$nama] = $this->bacaSheet($buku->getSheetByName($nama));
            }
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('File Excel tidak bisa dibaca (' . $e->getMessage() . ').');
        }

        $hasil = ['sheet' => [], 'total_baru' => 0];
        foreach ($peta as $nama => $sumber) {
            $hasil['sheet'][$nama] = $this->simpanSheet($sumber, $data[$nama], $userId, $tahun);
            $hasil['total_baru'] += $hasil['sheet'][$nama]['baru'];
        }

        return $hasil;
    }

    /**
     * Baca isi sheet. Sel berisi RUMUS (mis. Nama Barang yang diambil lewat VLOOKUP ke sheet Produk)
     * dibaca dari nilai hasil hitung yang tersimpan di file Excel, bukan teks rumusnya.
     * Sheet Produk sengaja tidak dimuat, jadi rumus tidak dihitung ulang di sini.
     */
    private function bacaSheet($ws): array
    {
        $arr = $ws->toArray(null, false, false, false);
        foreach ($arr as $i => $r) {
            foreach ($r as $c => $v) {
                if (is_string($v) && str_starts_with($v, '=')) {
                    try {
                        $arr[$i][$c] = $ws->getCell([$c + 1, $i + 1])->getOldCalculatedValue();
                    } catch (\Throwable $e) {
                        $arr[$i][$c] = null;
                    }
                }
            }
        }

        return $arr;
    }

    private function simpanSheet(string $sumber, array $baris, ?int $userId, ?int $tahun = null): array
    {
        $out = ['sumber' => $sumber, 'baru' => 0, 'dobel' => 0, 'kosong' => 0, 'luar' => 0, 'lewati' => []];

        // Cari baris judul kolom
        $kol = [];
        $mulai = null;
        foreach (array_slice($baris, 0, 15, true) as $i => $r) {
            $map = [];
            foreach ($r as $c => $v) {
                $t = strtolower(trim((string) $v));
                $kunci = match (true) {
                    str_contains($t, 'faktur')      => 'faktur',
                    $t === 'tanggal'                => 'tanggal',
                    $t === 'supplier'               => 'supplier',
                    $t === 'label'                  => 'label',
                    $t === 'jumlah'                 => 'jumlah',
                    str_contains($t, 'nama barang') => 'nama',
                    $t === 'keterangan'             => 'keterangan',
                    default                         => null,
                };
                if ($kunci && ! isset($map[$kunci])) {
                    $map[$kunci] = $c;
                }
            }
            if (isset($map['tanggal'], $map['label'], $map['jumlah'])) {
                $kol = $map;
                $mulai = $i + 1;
                break;
            }
        }
        if ($mulai === null) {
            throw new \RuntimeException("Judul kolom (No Faktur, Tanggal, Label, Jumlah) tidak ditemukan di sheet {$sumber}.");
        }

        $get = fn (array $r, string $k) => isset($kol[$k]) ? ($r[$kol[$k]] ?? null) : null;
        $teks = function ($v) {
            $v = is_string($v) ? trim($v) : (is_numeric($v) ? (string) $v : '');

            return ($v === '' || str_starts_with($v, '=')) ? null : $v;   // sel rumus yang tidak terbaca diabaikan
        };

        // Cadangan Nama Barang: bila selnya kosong / rumusnya tidak terbaca, ambil dari Master Product lewat Label
        // (sama seperti VLOOKUP di Excel).
        $master = [];
        foreach (\App\Modules\Master\Models\Product::query()->whereNotNull('label')->where('label', '!=', '')->orderBy('id')->get(['label', 'name']) as $pr) {
            $master[strtoupper(trim($pr->label))] ??= $pr->name;
        }

        $kumpul = [];
        $urut = [];
        foreach (array_slice($baris, $mulai, null, true) as $idxBaris => $r) {
            $label = $teks($get($r, 'label'));
            $tgl = $this->tanggal($get($r, 'tanggal'));
            $jml = $this->angka($get($r, 'jumlah'));
            if (! $label || ! $tgl || $jml === null) {
                // Baris yang hanya berisi nomor urut (template kosong) tidak dihitung sebagai "tidak lengkap"
                $isi = false;
                foreach ($kol as $idx) {
                    $x = $r[$idx] ?? null;
                    if ($x !== null && $x !== '') {
                        $isi = true;
                        break;
                    }
                }
                if ($isi) {
                    $out['kosong']++;
                    // catat baris yang dilewati: nomor baris Excel, apa yang kurang, dan isinya
                    $kurang = [];
                    if (! $tgl) { $kurang[] = 'Tanggal'; }
                    if (! $label) { $kurang[] = 'Label'; }
                    if ($jml === null) { $kurang[] = 'Jumlah'; }
                    $mentah = fn ($k) => ($v = $get($r, $k)) === null || $v === '' ? '-' : (is_scalar($v) ? (string) $v : '?');
                    $out['lewati'][] = [
                        'baris'  => $idxBaris + 1,
                        'kurang' => implode(', ', $kurang),
                        'isi'    => 'Faktur: ' . $mentah('faktur') . ' | Tanggal: ' . $mentah('tanggal') . ' | Label: ' . $mentah('label')
                                    . ' | Jumlah: ' . $mentah('jumlah') . ' | Ket: ' . $mentah('keterangan'),
                    ];
                }
                continue;
            }

            // wadah per tahun: baris yang tanggalnya bukan tahun wadah ini tidak disimpan
            if ($tahun !== null && (int) $tgl->format('Y') !== $tahun) {
                $out['luar']++;
                continue;
            }

            $faktur = $teks($get($r, 'faktur'));
            $ket = $teks($get($r, 'keterangan'));
            $dasar = implode('|', [$sumber, $faktur, $tgl->format('Y-m-d'), $label, $jml, $ket]);
            $urut[$dasar] = ($urut[$dasar] ?? 0) + 1;     // baris kembar yang memang ada di file tetap masuk semua

            $kumpul[] = [
                'sumber'      => $sumber,
                'no_faktur'   => $faktur,
                'tanggal'     => $tgl->format('Y-m-d'),
                'supplier'    => $teks($get($r, 'supplier')),
                'label'       => $label,
                'nama_barang' => $teks($get($r, 'nama')) ?? ($master[strtoupper($label)] ?? null),
                'jumlah'      => $jml,
                'keterangan'  => $ket,
                'batal'       => $ket !== null && stripos($ket, 'cancel') === 0,
                'kunci'       => md5($dasar . '#' . $urut[$dasar]),
                'created_by'  => $userId,
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
        }

        DB::transaction(function () use ($kumpul, &$out) {
            foreach (array_chunk($kumpul, 300) as $potong) {
                $out['baru'] += (int) DB::table('penerimaan_barang')->insertOrIgnore($potong);

                // Baris yang sudah ada tetapi Nama Barang / Supplier-nya masih kosong: lengkapi dari file
                // (hanya mengisi yang kosong, isian yang sudah ada tidak pernah ditimpa).
                $isian = [];
                foreach ($potong as $p) {
                    if ($p['nama_barang'] !== null || $p['supplier'] !== null) {
                        $isian[$p['kunci']] = $p;
                    }
                }
                if ($isian) {
                    $kosong = DB::table('penerimaan_barang')
                        ->whereIn('kunci', array_keys($isian))
                        ->where(function ($q) {
                            $q->whereNull('nama_barang')->orWhere('nama_barang', '')->orWhereNull('supplier')->orWhere('supplier', '');
                        })
                        ->get(['kunci', 'nama_barang', 'supplier']);
                    foreach ($kosong as $k) {
                        $baru = [];
                        if (($k->nama_barang === null || $k->nama_barang === '') && $isian[$k->kunci]['nama_barang'] !== null) {
                            $baru['nama_barang'] = $isian[$k->kunci]['nama_barang'];
                        }
                        if (($k->supplier === null || $k->supplier === '') && $isian[$k->kunci]['supplier'] !== null) {
                            $baru['supplier'] = $isian[$k->kunci]['supplier'];
                        }
                        if ($baru) {
                            DB::table('penerimaan_barang')->where('kunci', $k->kunci)->update($baru + ['updated_at' => now()]);
                        }
                    }
                }
            }
        });
        $out['dobel'] = count($kumpul) - $out['baru'];

        return $out;
    }

    private function tanggal($v): ?Carbon
    {
        if ($v === null || $v === '') {
            return null;
        }
        try {
            if ($v instanceof \DateTimeInterface) {
                return Carbon::instance($v)->startOfDay();
            }
            if (is_numeric($v) && $v > 20000) {   // nomor seri tanggal Excel
                return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $v))->startOfDay();
            }
            $s = trim((string) $v);
            if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $s, $m)) {
                return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
            }

            return Carbon::parse($s)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function angka($v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return (int) round((float) $v);
        }
        $s = preg_replace('/[^0-9\-]/', '', (string) $v);

        return ($s === '' || $s === '-') ? null : (int) $s;
    }
}
