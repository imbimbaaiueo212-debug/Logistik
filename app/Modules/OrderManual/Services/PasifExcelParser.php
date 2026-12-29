<?php

namespace App\Modules\OrderManual\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Membaca Excel Pasif.
 *  - Modul Pasif   : kolom NO | biMBA UNIT | KODE | JUMLAH | KET (satu sheet = satu periode)
 *  - Kaos & ATK    : kolom NAMA UNIT | NO KW | TGL BAYAR | NIM | NAMA MURID | ... kolom jumlah per kode (rincian per murid)
 *
 * Pembacaan baris dipisah dari pembukaan file supaya mudah diuji (modulDariBaris / kaosDariBaris menerima array 2 dimensi).
 */
class PasifExcelParser
{
    /** Kode barang Kaos & ATK: di order Modul Pasif bisa dilewati karena sudah masuk order Kaos & ATK. */
    public static function kodeKaosAtk(string $kode): bool
    {
        return (bool) preg_match('/^(KA(S|M|L|XL|XXL|XXXL)\d*|KPK|TASMBA|BCABS\.?\d*)$/i', trim($kode));
    }

    /** @return array<int,array{nama:string,baris:int}> */
    public static function daftarSheet(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $info = $reader->listWorksheetInfo($path);
        $hasil = [];
        foreach ($info as $s) {
            $hasil[] = ['nama' => $s['worksheetName'], 'baris' => (int) $s['totalRows']];
        }

        return $hasil;
    }

    public static function bacaSheet(string $path, string $namaSheet): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$namaSheet]);
        $ss = $reader->load($path);
        $ws = $ss->getSheetByName($namaSheet) ?? $ss->getActiveSheet();
        $rows = $ws->toArray(null, true, false, false);   // nilai mentah, tanpa format
        $ss->disconnectWorksheets();

        return $rows;
    }

    private static function teks($v): string
    {
        return trim((string) ($v ?? ''));
    }

    private static function angka($v): int
    {
        if ($v === null || $v === '') {
            return 0;
        }

        return (int) round((float) str_replace(',', '.', (string) $v));
    }

    private static function tanggal($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $v)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        $t = strtotime((string) $v);

        return $t ? date('Y-m-d', $t) : null;
    }

    /**
     * @return array{periode:string,units:array<string,array<int,array{kode:string,qty:int,ket:string}>>,baris:int}
     */
    public static function modulDariBaris(array $rows): array
    {
        $judul = '';
        $hdr = null;
        $kol = [];
        foreach ($rows as $i => $r) {
            $r = array_values($r);
            if ($judul === '') {
                foreach ($r as $c) {
                    if (self::teks($c) !== '' && ! preg_match('/^(NO|biMBA UNIT)$/i', self::teks($c))) {
                        $judul = self::teks($c);
                        break;
                    }
                }
            }
            foreach ($r as $j => $c) {
                if (preg_match('/^bimba\s*unit$/i', self::teks($c))) {
                    $hdr = $i;
                    $kol['unit'] = $j;
                }
            }
            if ($hdr !== null) {
                foreach ($r as $j => $c) {
                    $t = strtoupper(self::teks($c));
                    if ($t === 'KODE') {
                        $kol['kode'] = $j;
                    } elseif ($t === 'JUMLAH') {
                        $kol['qty'] = $j;
                    } elseif ($t === 'KET' || $t === 'KETERANGAN') {
                        $kol['ket'] = $j;
                    }
                }
                break;
            }
        }
        if ($hdr === null || ! isset($kol['kode'], $kol['qty'])) {
            throw new \RuntimeException('Sheet ini bukan format Modul Pasif (kolom "biMBA UNIT", "KODE", "JUMLAH" tidak ditemukan).');
        }

        $units = [];
        $baris = 0;
        foreach ($rows as $i => $r) {
            if ($i <= $hdr) {
                continue;
            }
            $r = array_values($r);
            $unit = self::teks($r[$kol['unit']] ?? '');
            $kode = self::teks($r[$kol['kode']] ?? '');
            $qty = self::angka($r[$kol['qty']] ?? null);
            if ($unit === '' || $kode === '' || $qty <= 0) {
                continue;
            }
            $units[$unit][] = ['kode' => $kode, 'qty' => $qty, 'ket' => self::teks($r[$kol['ket'] ?? -1] ?? '')];
            $baris++;
        }

        return ['periode' => $judul, 'units' => $units, 'baris' => $baris];
    }

    /**
     * @return array{periode:string,units:array,baris:int,detail:array}
     *   units[nama] = [[kode, qty, ket]] (jumlah per kode digabung per unit); detail = rincian per murid
     */
    public static function kaosDariBaris(array $rows): array
    {
        $judul = '';
        $hdr = null;
        $kol = [];
        foreach ($rows as $i => $r) {
            $r = array_values($r);
            if ($judul === '' && $hdr === null) {
                foreach ($r as $c) {
                    if (self::teks($c) !== '' && ! preg_match('/^NO$/i', self::teks($c))) {
                        $judul = self::teks($c);
                        break;
                    }
                }
            }
            foreach ($r as $j => $c) {
                if (preg_match('/^nama\s*unit$/i', self::teks($c))) {
                    $hdr = $i;
                }
            }
            if ($hdr !== null) {
                $kol = $r;
                break;
            }
        }
        if ($hdr === null) {
            throw new \RuntimeException('Sheet ini bukan format Kaos & ATK (kolom "NAMA UNIT" tidak ditemukan).');
        }

        $idx = ['unit' => null, 'kw' => null, 'tgl' => null, 'nim' => null, 'murid' => null];
        $kaos = [];       // [[kolom kode, kolom jumlah]]
        $barang = [];     // kolom => kode (KPK, TASMBA, BCABS 01 -> BCABS.01)
        $jml1 = $jml2 = $kodePendek = $kodePanjang = null;
        foreach ($kol as $j => $c) {
            $h = strtoupper(self::teks($c));
            if ($h === 'NAMA UNIT') {
                $idx['unit'] = $j;
            } elseif ($h === 'NO KW') {
                $idx['kw'] = $j;
            } elseif ($h === 'TGL BAYAR') {
                $idx['tgl'] = $j;
            } elseif ($h === 'NIM') {
                $idx['nim'] = $j;
            } elseif ($h === 'NAMA MURID') {
                $idx['murid'] = $j;
            } elseif ($h === 'JUMLAH') {
                $jml1 = $j;
            } elseif ($h === 'JUMLAH2') {
                $jml2 = $j;
            } elseif (str_starts_with($h, 'KAOS SIZE') && str_contains($h, 'PENDEK')) {
                $kodePendek = $j;
            } elseif (str_starts_with($h, 'KAOS SIZE') && str_contains($h, 'PANJANG')) {
                $kodePanjang = $j;
            } elseif ($h !== '' && $h !== 'NO' && ! in_array($h, ['JUMLAH', 'JUMLAH2'], true)) {
                $barang[$j] = preg_match('/^([A-Z]+)\s+(\d+)$/', $h, $m) ? $m[1] . '.' . $m[2] : str_replace(' ', '', $h);
            }
        }
        if ($idx['unit'] === null) {
            throw new \RuntimeException('Kolom "NAMA UNIT" tidak ditemukan.');
        }

        $units = [];
        $detail = [];
        $baris = 0;
        foreach ($rows as $i => $r) {
            if ($i <= $hdr) {
                continue;
            }
            $r = array_values($r);
            $unit = self::teks($r[$idx['unit']] ?? '');
            if ($unit === '') {
                continue;
            }
            $item = [];
            $tambah = function (string $kode, int $qty) use (&$item) {
                $kode = trim($kode);
                if ($kode !== '' && $qty > 0) {
                    $item[$kode] = ($item[$kode] ?? 0) + $qty;
                }
            };
            if ($kodePendek !== null) {
                $k = self::teks($r[$kodePendek] ?? '');
                $tambah($k, $k !== '' ? max(1, self::angka($r[$jml1] ?? null)) : 0);
            }
            if ($kodePanjang !== null) {
                $k = self::teks($r[$kodePanjang] ?? '');
                $tambah($k, $k !== '' ? max(1, self::angka($r[$jml2] ?? null)) : 0);
            }
            foreach ($barang as $j => $kode) {
                $tambah($kode, self::angka($r[$j] ?? null));
            }
            if (! $item) {
                continue;
            }
            foreach ($item as $kode => $qty) {
                $units[$unit][$kode] = ($units[$unit][$kode] ?? 0) + $qty;
            }
            $rincian = [];
            foreach ($item as $kode => $qty) {
                $rincian[] = ['kode' => $kode, 'qty' => $qty];
            }
            $detail[$unit][] = [
                'no_kw'      => self::teks($r[$idx['kw'] ?? -1] ?? ''),
                'tgl_bayar'  => self::tanggal($r[$idx['tgl'] ?? -1] ?? null),
                'nim'        => self::teks($r[$idx['nim'] ?? -1] ?? ''),
                'nama_murid' => self::teks($r[$idx['murid'] ?? -1] ?? ''),
                'rincian'    => $rincian,
            ];
            $baris++;
        }

        $hasil = [];
        foreach ($units as $u => $kodeQty) {
            foreach ($kodeQty as $kode => $qty) {
                $hasil[$u][] = ['kode' => $kode, 'qty' => $qty, 'ket' => ''];
            }
        }

        return ['periode' => $judul, 'units' => $hasil, 'baris' => $baris, 'detail' => $detail];
    }
}
