<?php

namespace App\Modules\OrderManual\Services;

use App\Modules\Master\Models\UserExportBimbaShop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mencocokkan nama unit di Excel dengan akun unit di biMBA Shop (Billing First = nama unit, Billing Last = No Cab).
 *
 * Urutan:
 *  1. alias   : pasangan yang pernah dipilih manual (diingat)
 *  2. exact   : sama persis setelah dinormalkan (huruf besar/kecil, spasi, tanda baca diabaikan)
 *  2b. sebagian kata : semua kata nama Excel ada di nama Shop (mis. Bategede ~ Bategede Jepara)
 *  3. mirip   : selisih 1-2 huruf dan hanya ada SATU kandidat terdekat (mis. Cibolegar ~ Ciboleger)
 *  4. pilih   : ada kandidat mirip tetapi tidak pasti -> dipilih manual
 *  5. tidak   : tidak ada yang mirip
 */
class PasifUnitMatcher
{
    /** @var array<int,array{first:string,last:string,norm:string,alamat:string,kota:string,telp:string}> */
    private array $akun = [];
    private array $byNorm = [];
    private array $alias = [];

    public function __construct()
    {
        // Sumber daftar unit = Unit Kemitraan berstatus "Unit Pasif" (data yang sama dengan
        // halaman Unit + User Matching). No Cab dari sini; alamat/telp dilengkapi dari User Shop
        // bila ada akun dengan No Cab yang sama.
        $shop = [];
        $shopNama = [];
        foreach (UserExportBimbaShop::query()
            ->whereNotNull('billing_last_name')->where('billing_last_name', '!=', '')
            ->get(['billing_first_name', 'billing_last_name', 'billing_address_1', 'billing_city', 'billing_phone']) as $r) {
            $k = ltrim(str_replace('.', '', trim((string) $r->billing_last_name)), '0');
            $shop[$k] ??= $r;
            if (trim((string) $r->billing_first_name) !== '') {
                $shopNama[$k][] = trim((string) $r->billing_first_name);
            }
        }

        $seen = [];
        $units = Schema::hasTable('unit_kemitraan')
            ? DB::table('unit_kemitraan')
                ->where('status_pengelolaan', 'Unit Pasif')
                ->whereNotNull('bimba_aiueo_unit')->where('bimba_aiueo_unit', '!=', '')
                ->get(['no_cab', 'bimba_aiueo_unit', 'ops'])
            : collect();

        foreach ($units as $u) {
            $cab = ltrim(str_replace('.', '', trim((string) $u->no_cab)), '0'); // titik diabaikan
            $sh  = $shop[$cab] ?? null;
            // No Cab di memo = penulisan di User Shop bila akunnya ada (mis. 18051), bila tidak, milik Unit Kemitraan.
            $last = $sh ? trim((string) $sh->billing_last_name) : trim((string) $u->no_cab);

            // Satu unit bisa dikenal dengan beberapa nama: nama di Unit Kemitraan dan nama (Billing First) di User Shop.
            $namaUnit = array_merge([trim((string) $u->bimba_aiueo_unit)], $shopNama[$cab] ?? []);
            $normShop = array_map([self::class, 'norm'], $shopNama[$cab] ?? []);
            foreach ($namaUnit as $first) {
                $kunci = self::norm($first) . '|' . $cab;
                if ($first === '' || isset($seen[$kunci])) {
                    continue;
                }
                $seen[$kunci] = true;
                $a = [
                    'first'  => $first,
                    'last'   => $last,
                    'aktif'  => strtolower(trim((string) ($u->ops ?? ''))) === 'active', // Status Operasional unit
                    'dariShop' => in_array(self::norm($first), $normShop, true), // nama ini juga tertulis di akun Shop unit tsb
                    'norm'   => self::norm($first),
                    'tok'    => self::token($first),
                    'alamat' => trim((string) ($sh->billing_address_1 ?? '')),
                    'kota'   => trim((string) ($sh->billing_city ?? '')),
                    'telp'   => trim((string) ($sh->billing_phone ?? '')),
                ];
                $i = count($this->akun);
                $this->akun[$i] = $a;
                $this->byNorm[$a['norm']][] = $i;
            }
        }

        if (Schema::hasTable('manual_pasif_alias')) {
            foreach (DB::table('manual_pasif_alias')->get() as $al) {
                $this->alias[$al->nama_norm] = ['first' => $al->billing_first_name, 'last' => (string) $al->billing_last_name];
            }
        }
    }

    public static function norm(?string $s): string
    {
        $s = mb_strtolower(trim((string) $s));

        return preg_replace('/[^a-z0-9]+/', '', $s) ?? '';
    }

    /** Kata-kata nama (huruf kecil, tanpa tanda baca): "Bategede Jepara" -> [bategede, jepara]. */
    public static function token(?string $s): array
    {
        $t = preg_split('/[^a-z0-9]+/', mb_strtolower(trim((string) $s)), -1, PREG_SPLIT_NO_EMPTY);

        return $t ?: [];
    }

    /** Kunci pilihan di dropdown: "nama||no cab". */
    public static function kunci(array $a): string
    {
        return $a['first'] . '||' . $a['last'];
    }

    public function cariKunci(string $kunci): ?array
    {
        [$first, $last] = array_pad(explode('||', $kunci, 2), 2, '');
        foreach ($this->byNorm[self::norm($first)] ?? [] as $i) {
            if ($this->akun[$i]['last'] === $last) {
                return $this->akun[$i];
            }
        }

        return null;
    }

    /**
     * @return array{status:string,unit:?array,kandidat:array,skor:?float}
     */
    public function cocokkan(string $namaExcel): array
    {
        $h = $this->cocokkanMentah($namaExcel);

        // Satu unit bisa muncul dua kali (nama Unit Kemitraan + nama Shop): gabungkan per No Cab.
        $uniq = [];
        foreach ($h['kandidat'] as $k) {
            $uniq[ltrim(str_replace('.', '', $k['last']), '0')] ??= $k;
        }
        // Beberapa unit Pasif bernama sama: utamakan yang Status Operasionalnya Active (yang Closed dibuang).
        if (count($uniq) > 1) {
            $aktif = array_filter($uniq, fn ($k) => ! empty($k['aktif']));
            if ($aktif && count($aktif) < count($uniq)) {
                $uniq = $aktif;
            }
        }
        $h['kandidat'] = array_values($uniq);
        if ($h['status'] === 'pilih' && count($uniq) === 1 && ($h['skor'] ?? 0) >= 0.9) {
            $h['unit'] = $h['kandidat'][0];
            $h['status'] = ($h['skor'] ?? 0) >= 1.0 ? 'exact' : 'mirip';
        }

        return $h;
    }

    private function cocokkanMentah(string $namaExcel): array
    {
        $n = self::norm($namaExcel);
        $hasil = ['status' => 'tidak', 'unit' => null, 'kandidat' => [], 'skor' => null];
        if ($n === '') {
            return $hasil;
        }

        // 1. alias (pilihan manual terdahulu)
        if (isset($this->alias[$n])) {
            $a = $this->cariKunci($this->alias[$n]['first'] . '||' . $this->alias[$n]['last']);
            if ($a) {
                return ['status' => 'alias', 'unit' => $a, 'kandidat' => [$a], 'skor' => 1.0];
            }
        }

        // 2. exact
        if (! empty($this->byNorm[$n])) {
            $cocok = array_map(fn ($i) => $this->akun[$i], $this->byNorm[$n]);
            if (count($cocok) > 1) {
                // Nama sama di beberapa unit Pasif: pilih yang namanya persis sama dengan Billing First akun Shop-nya.
                $dariShop = [];
                foreach ($cocok as $c) {
                    if (! empty($c['dariShop'])) {
                        $dariShop[ltrim(str_replace('.', '', $c['last']), '0')] = $c;
                    }
                }
                if (count($dariShop) === 1) {
                    $cocok = array_values($dariShop);
                }
            }
            if (count($cocok) === 1) {
                return ['status' => 'exact', 'unit' => $cocok[0], 'kandidat' => $cocok, 'skor' => 1.0];
            }

            return ['status' => 'pilih', 'unit' => null, 'kandidat' => $cocok, 'skor' => 1.0];   // nama sama, No Cab beda
        }

        // 2b. nama Excel adalah bagian dari nama unit di Shop, per kata:
        //     "Bategede" ~ "Bategede Jepara". Satu kandidat = mirip (otomatis); lebih dari satu = pilih manual.
        $tokExcel = self::token($namaExcel);
        if ($tokExcel && strlen($n) >= 4) {
            $isi = [];
            foreach ($this->akun as $i => $a) {
                $tok = $a['tok'];
                if (! $tok || strlen($a['norm']) < 4) {
                    continue;
                }
                if (! array_diff($tokExcel, $tok)) {   // semua kata nama Excel ada di nama Shop (tidak sebaliknya, supaya "Alam Jaya" tidak ikut ke "Alam")
                    $isi[$i] = count($tok);
                }
            }
            if ($isi) {
                asort($isi);
                $cocok = array_map(fn ($i) => $this->akun[$i], array_slice(array_keys($isi), 0, 8));
                if (count($isi) === 1) {
                    return ['status' => 'mirip', 'unit' => $cocok[0], 'kandidat' => $cocok, 'skor' => 0.9];
                }

                return ['status' => 'pilih', 'unit' => null, 'kandidat' => $cocok, 'skor' => 0.9];
            }
        }

        // 3-5. mirip
        $skor = [];
        foreach ($this->akun as $i => $a) {
            $d = $this->jarak($n, $a['norm']);
            $panjang = max(strlen($n), strlen($a['norm']), 1);
            $skor[$i] = [$d, 1 - ($d / $panjang)];
        }
        uasort($skor, fn ($x, $y) => [$x[0], -$x[1]] <=> [$y[0], -$y[1]]);
        $top = array_slice($skor, 0, 5, true);
        foreach ($top as $i => [$d, $sim]) {
            if ($sim >= 0.6) {
                $hasil['kandidat'][] = $this->akun[$i];
            }
        }
        if (! $hasil['kandidat']) {
            return $hasil;
        }

        $minD = reset($top)[0];
        $sebanding = array_filter($top, fn ($x) => $x[0] === $minD);
        $hasil['skor'] = round(reset($top)[1], 3);
        if ($minD <= 2 && $hasil['skor'] >= 0.85 && count($sebanding) === 1) {
            $hasil['status'] = 'mirip';
            $hasil['unit'] = $hasil['kandidat'][0];

            return $hasil;
        }
        $hasil['status'] = 'pilih';

        return $hasil;
    }

    private function jarak(string $a, string $b): int
    {
        if (strlen($a) > 250 || strlen($b) > 250) {
            return 99;
        }

        return levenshtein($a, $b);
    }
}