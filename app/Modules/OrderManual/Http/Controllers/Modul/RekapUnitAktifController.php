<?php

namespace App\Modules\OrderManual\Http\Controllers\Modul;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Rekap unit berstatus Active, Unit Aktif - YPAI (Unit Kemitraan: ops Active, status_pengelolaan Unit Aktif, mitra_pengelolaan YPAI) + pesanan TERAKHIR di biMBA Shop
 * dan vendor / stokis yang melayaninya.
 *
 * Acuan: tabel unit_kemitraan (ops = Active) dan bimbashop_orders.
 * Pencocokan: No Cab (billing_last_name Shop, tanpa titik & nol di depan); bila tidak ada,
 * nama unit (billing_first_name Shop) yang persis sama dengan nama unit.
 */
class RekapUnitAktifController extends Controller
{
    /**
     * Kunci No Cab: TITIK DIPERTAHANKAN (1805.1 tidak sama dengan 18051). Nol di depan bagian bulat diabaikan
     * (0154 = 00154 = 154) dan akhiran ".0" buatan Excel dibuang (2123.0 = 2123).
     */
    public static function kunciCab($v): string
    {
        $v = strtoupper(preg_replace('/[^A-Za-z0-9.]/', '', trim((string) $v)));
        $v = trim($v, '.');
        if ($v === '') {
            return '';
        }
        $v = preg_replace('/\.0+$/', '', $v);
        $bagian = explode('.', $v, 2);
        $depan = ltrim($bagian[0], '0');
        $depan = $depan === '' ? '0' : $depan;

        return isset($bagian[1]) ? $depan . '.' . $bagian[1] : $depan;
    }

    /** No Cab yang ditulis di akhir nama akun Shop, mis. "30 Ilir 0308" => 0308. */
    public static function cabDiAkhirNama($v): string
    {
        return preg_match('/(?:^|\s)(\d{3,5}(?:\.\d+)?)\s*$/', trim((string) $v), $m) ? self::kunciCab($m[1]) : '';
    }

    /** Nama tanpa No Cab di belakangnya, mis. "30 Ilir 0308" => "30 Ilir". */
    public static function namaTanpaCab($v): string
    {
        return trim(preg_replace('/(?:^|\s)\d{3,5}(?:\.\d+)?\s*$/', '', trim((string) $v)));
    }

    public static function kunciNama($v): string
    {
        $v = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $v));

        return preg_replace('/^(bimba|aiueo)+/', '', $v);
    }

    /** Role WordPress bisa berbentuk teks biasa ("customer, blocked") atau serial PHP; ambil nama role-nya saja. */
    public static function rolesBersih($v): array
    {
        $v = trim((string) $v);
        if ($v === '') {
            return [];
        }
        if (preg_match_all('/s:\d+:"([^"]+)"/', $v, $m) && $m[1]) {
            return array_values(array_unique(array_map('trim', $m[1])));
        }

        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;|]/', $v)))));
    }

    private static function rumahDariSku($sku): ?string
    {
        $s = strtoupper(trim((string) $sku));
        if (preg_match('/(JKTP|JKT|DLC|EBT|INV|BSS)$/', $s, $m)) {
            return $m[1];
        }
        if (preg_match('/-LG$/', $s)) {
            return 'LG';
        }

        return null;
    }

    /** Hasil dihitung ulang paling cepat tiap 10 menit (tombol "Segarkan data" memaksa hitung ulang). */
    public function dataRekap(bool $segarkan = false): array
    {
        $kunci = 'rekap_unit_aktif_souvenir_v40';
        $cache = \Illuminate\Support\Facades\Cache::store();
        try {
            if ($segarkan) {
                $cache->forget($kunci);
            }
            $isi = $cache->get($kunci);
            if (is_string($isi) && ($raw = @gzuncompress(base64_decode($isi))) !== false && is_array($hasil = @unserialize($raw))) {
                return $hasil;
            }
        } catch (\Throwable $e) {
            // cache bermasalah: hitung langsung
        }

        $data = $this->susun();
        $hasil = ['waktu' => date('d/m/Y H:i'), 'data' => $data, 'diag' => $this->diag];

        // Hasil dimampatkan supaya muat di tabel cache (MySQL "server has gone away" bila terlalu besar); gagal simpan tidak fatal
        try {
            $cache->put($kunci, base64_encode(gzcompress(serialize($hasil), 6)), 600);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Rekap unit aktif: cache gagal disimpan - ' . $e->getMessage());
        }

        return $hasil;
    }

    /** Ringkasan pemeriksaan pencocokan (diisi oleh susun()). */
    public array $diag = [];

    /** @return array<int,array<string,mixed>> */
    public function susun(): array
    {
        @set_time_limit(300);

        $units = DB::table('unit_kemitraan')
            ->whereRaw("LOWER(TRIM(ops)) = 'active'")
            // Sama seperti halaman Unit + User Matching: Status Pengelolaan = Unit Aktif, Mitra Pengelolaan = YPAI (PUW1 beda alur, tidak dipanggil), Status Operasional = Active
            // Status Pengelolaan Unit Aktif; khusus jenis MMU kolom ini kosong (NULL) di data, tetap dipanggil
            ->where(function ($q) {
                $q->whereRaw("LOWER(TRIM(status_pengelolaan)) = 'unit aktif'")
                  ->orWhere(function ($q2) {
                      $q2->whereRaw("TRIM(COALESCE(status_pengelolaan, '')) = ''")
                         ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = 'mmu'");
                  });
            })
            // Jenis Unit (kolom status) yang dipanggil: MK, MK Rinda, MKU, MM, MMU, Unit Aktif, dan yang kosong
            ->where(function ($q) {
                $q->whereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('', 'mk', 'mk rinda', 'mku', 'mm', 'mmu', 'unit aktif')");
            })
            ->whereRaw("LOWER(COALESCE(status_pengelolaan, '')) NOT LIKE '%pasif%'")
            ->whereRaw("LOWER(COALESCE(status, '')) NOT LIKE '%pasif%'")
            ->whereRaw("UPPER(TRIM(mitra_pengelolaan)) = 'YPAI'")
            ->orderBy('bimba_aiueo_unit')
            ->get(array_merge(['no_cab', 'bimba_aiueo_unit', 'no_induk_mitra', 'status_pengelolaan', 'mitra_pengelolaan', 'vendor_stokis_1', 'vendor_stokis_2'],
                array_values(array_filter(['status', 'status_unit', 'status_ops_unit_bimba', 'id_record', 'ops', 'no_telp_unit', 'alamat_unit', 'rt', 'rw', 'provinsi', 'kab_kota', 'kecamatan', 'kel_desa', 'kode_pos'], fn ($c) => \Illuminate\Support\Facades\Schema::hasColumn('unit_kemitraan', $c)))));

        $baris = [];
        $petaCab = [];
        $petaNama = [];
        $petaEmail = [];
        foreach ($units as $i => $u) {
            $baris[$i] = [
                'nama'      => trim((string) $u->bimba_aiueo_unit),
                'no_cab'    => trim((string) $u->no_cab),
                'kelola'    => trim((string) $u->status_pengelolaan),
                'nim'       => trim((string) $u->no_induk_mitra),
                'kelompok'  => str_starts_with(strtoupper(trim((string) $u->mitra_pengelolaan)), 'PUW1') ? 'PUA' : 'YPAI',
                'roles'     => [],
                'alasan'    => [],
                'vendor_um' => array_values(array_filter([trim((string) $u->vendor_stokis_1), trim((string) $u->vendor_stokis_2)])),
                'vs1'       => trim((string) $u->vendor_stokis_1),
                'vs2'       => trim((string) $u->vendor_stokis_2),
                'u'         => [
                    'id_record' => (string) ($u->id_record ?? ''), 'jenis' => (string) ($u->status ?? ''), 'ops' => (string) ($u->ops ?? ''),
                    'telp' => (string) ($u->no_telp_unit ?? ''), 'alamat' => (string) ($u->alamat_unit ?? ''), 'rt' => (string) ($u->rt ?? ''), 'rw' => (string) ($u->rw ?? ''),
                    'prov' => (string) ($u->provinsi ?? ''), 'kab' => (string) ($u->kab_kota ?? ''), 'kec' => (string) ($u->kecamatan ?? ''), 'kel' => (string) ($u->kel_desa ?? ''), 'pos' => (string) ($u->kode_pos ?? ''),
                ],
                'shop'      => null,  // akun Shop yang cocok (ID, first_name, last_name); akun role ua* didahulukan
                'order'     => [],   // order_id => data
            ];
            foreach (['status', 'status_unit', 'status_ops_unit_bimba'] as $kol) {
                if (isset($u->$kol) && preg_match('/blo(c)?k/i', (string) $u->$kol)) {
                    $baris[$i]['alasan'][] = 'Unit Kemitraan ' . $kol . ': ' . trim((string) $u->$kol);
                }
            }
            $kc = self::kunciCab($u->no_cab);
            if ($kc !== '') {
                $petaCab[$kc] ??= $i;
            }
            $kn = self::kunciNama($u->bimba_aiueo_unit);
            if ($kn !== '') {
                // nama kembar antar unit aktif = ambigu, jangan dipakai
                $petaNama[$kn] = array_key_exists($kn, $petaNama) ? -1 : $i;
            }
        }

        // Role akun biMBA Shop (untuk mengenali akun BLOK), dicocokkan ke unit lewat No Cab / nama.
        foreach (DB::table('user_export_bimba_shop')->get(['ID', 'last_name', 'billing_first_name', 'billing_last_name', 'roles', 'nickname', 'description', 'display_name', 'first_name', 'user_email', 'billing_email']) as $us) {
            $kc = self::kunciCab($us->billing_last_name);
            $kn = self::kunciNama($us->billing_first_name);
            $idx = ($kc !== '' && isset($petaCab[$kc])) ? $petaCab[$kc]
                : (($kn !== '' && isset($petaNama[$kn]) && $petaNama[$kn] >= 0) ? $petaNama[$kn] : null);
            if ($idx === null) {
                // No Cab bisa tertulis di akhir nama akun ("30 Ilir 0308")
                foreach ([$us->first_name, $us->display_name, $us->billing_first_name] as $nm) {
                    $t = self::cabDiAkhirNama($nm);
                    if ($t !== '' && isset($petaCab[$t])) {
                        $idx = $petaCab[$t];
                        break;
                    }
                }
            }
            if ($idx === null) {
                continue;
            }
            // email akun = penghubung paling kuat ke pesanan Shop
            foreach ([$us->user_email, $us->billing_email] as $em) {
                $em = strtolower(trim((string) $em));
                if ($em !== '' && str_contains($em, '@')) {
                    $petaEmail[$em] ??= $idx;
                }
            }
            $adaUa = (bool) array_filter(self::rolesBersih($us->roles), fn ($rl) => preg_match(self::POLA_AKUN, $rl));
            if ($baris[$idx]['shop'] === null || ($adaUa && empty($baris[$idx]['shop']['ua']))) {
                $baris[$idx]['shop'] = ['id' => (string) ($us->ID ?? ''), 'first' => (string) $us->first_name, 'last' => (string) $us->last_name, 'roles' => implode(', ', self::rolesBersih($us->roles)), 'ua' => $adaUa];
            }
            foreach (self::rolesBersih($us->roles) as $rl) {
                $baris[$idx]['roles'][$rl] = true;
                if (preg_match('/^ua[_\s\-]?blo(c)?k/i', $rl)) {
                    $baris[$idx]['ua_block'] = true;
                }
            }
            foreach (['roles', 'nickname', 'description', 'display_name'] as $kol) {
                // roles: kata "blok" apa pun dihitung; nickname/description/display_name sering berisi alamat ("Blok RED", "Kp. Blokang"), jadi hanya penanda akun yang dihitung
                $pola = $kol === 'roles' ? '/blo(c)?k/i' : '/ua[_\s\-]?blo(c)?k|\bdiblo(c)?k|akun\s*blo(c)?k|\bblo(c)?k\s*akun/i';
                if (preg_match($pola, (string) $us->$kol)) {
                    $baris[$idx]['alasan'][] = 'Akun Shop ' . $kol . ': ' . mb_substr(trim((string) $us->$kol), 0, 60);
                }
            }
        }

        // Satu order = satu baris (agregasi di database), jauh lebih ringan daripada membaca semua baris item.
        $orders = DB::table('bimbashop_orders')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere(function ($q2) {
                    $q2->where('status', 'not like', '%cancel%')
                       ->where('status', 'not like', '%fail%')
                       ->where('status', 'not like', '%refund%');
                });
            })
            ->groupBy('order_id')
            ->selectRaw("order_id, MAX(id) AS mid, MAX(order_date) AS tgl, MAX(status) AS status,
                MAX(billing_first_name) AS bfn, MAX(billing_last_name) AS bln, MAX(billing_email) AS bem,
                MAX(NULLIF(TRIM(dokan_vendor_name), '')) AS vendor,
                MAX(NULLIF(TRIM(customer_roles), '')) AS croles,
                GROUP_CONCAT(DISTINCT UPPER(RIGHT(TRIM(item_sku), 5)) SEPARATOR ',') AS akhiran");

        $tgl_min = null; $tgl_max = null; $nOrder = 0; $nCocok = 0; $takCocok = [];
        foreach ($orders->cursor() as $r) {
            $nOrder++;
            if ($r->tgl !== null) {
                $tgl_min = $tgl_min === null || $r->tgl < $tgl_min ? $r->tgl : $tgl_min;
                $tgl_max = $tgl_max === null || $r->tgl > $tgl_max ? $r->tgl : $tgl_max;
            }
            $idx = null;
            $kc = self::kunciCab($r->bln);
            $em = strtolower(trim((string) $r->bem));
            if ($kc !== '' && isset($petaCab[$kc])) {
                $idx = $petaCab[$kc];
            } elseif ($em !== '' && isset($petaEmail[$em])) {
                $idx = $petaEmail[$em];
            } else {
                $tk = self::cabDiAkhirNama($r->bfn);
                if ($tk !== '' && isset($petaCab[$tk])) {
                    $idx = $petaCab[$tk];
                } else {
                    foreach ([$r->bfn, self::namaTanpaCab($r->bfn)] as $nm) {
                        $kn = self::kunciNama($nm);
                        if ($kn !== '' && isset($petaNama[$kn]) && $petaNama[$kn] >= 0) {
                            $idx = $petaNama[$kn];
                            break;
                        }
                    }
                }
            }
            if ($idx === null) {
                $kt = trim((string) $r->bfn) . '|' . trim((string) $r->bln);
                $takCocok[$kt] ??= ['nama' => trim((string) $r->bfn), 'cab' => trim((string) $r->bln), 'n' => 0, 'tgl' => null];
                $takCocok[$kt]['n']++;
                if ($takCocok[$kt]['tgl'] === null || $r->tgl > $takCocok[$kt]['tgl']) {
                    $takCocok[$kt]['tgl'] = $r->tgl;
                }
                continue;
            }
            $nCocok++;
            $rumah = [];
            $boleh = false; // ada minimal satu item yang BUKAN DLC / EBT / LG (item tanpa kode SKU tetap boleh)
            foreach (explode(',', (string) $r->akhiran) as $ak) {
                $rm = self::rumahDariSku($ak);
                if ($rm !== null) {
                    $rumah[$rm] = true;
                }
                if ($rm === null || ! in_array($rm, ['DLC', 'EBT', 'LG'], true)) {
                    $boleh = true;
                }
            }
            $baris[$idx]['order'][(string) $r->order_id] = [
                'id' => (int) $r->mid, 'tgl' => $r->tgl, 'status' => trim((string) $r->status),
                'vendor' => trim((string) $r->vendor), 'rumah' => $rumah, 'croles' => trim((string) $r->croles),
                'bayar' => (bool) preg_match('/process|complet|selesai|proses|paid|dibayar/i', (string) $r->status),
                'jkt' => isset($rumah['JKT']),
                'boleh' => $boleh,
                // pesanan PASIF (kode SKU JKTP / vendor pasif) tidak ikut dihitung untuk unit aktif
                'pasif' => isset($rumah['JKTP']) || (bool) preg_match('/pasif/i', (string) $r->vendor),
            ];
        }

        $hitungRole = [];
        foreach ($baris as $b) {
            if (! $b['roles']) {
                $hitungRole['(tidak ada akun)'] = ($hitungRole['(tidak ada akun)'] ?? 0) + 1;
            }
            foreach (array_keys($b['roles']) as $rl) {
                $kunciRl = preg_match('/^ua_/i', $rl) ? 'ua_* (akun unit aktif)' : $rl;
                $hitungRole[$kunciRl] = ($hitungRole[$kunciRl] ?? 0) + 1;
            }
        }
        arsort($hitungRole);

        uasort($takCocok, fn ($x, $y) => $y['n'] <=> $x['n']);
        $this->diag = [
            'order' => $nOrder, 'cocok' => $nCocok, 'tak_cocok' => $nOrder - $nCocok,
            'tgl_min' => $tgl_min ? substr((string) $tgl_min, 0, 10) : null,
            'tgl_max' => $tgl_max ? substr((string) $tgl_max, 0, 10) : null,
            'contoh' => array_slice(array_values($takCocok), 0, 40),
            'role' => array_slice($hitungRole, 0, 25, true),
        ];

        $hasil = [];
        $hariIni = Carbon::now()->startOfDay();
        foreach ($baris as $b) {
            // tiga cara menghitung "pesanan terakhir"
            $varian = [];
            foreach (['stok' => fn ($o) => ! $o['pasif'] && $o['bayar'] && $o['boleh'] && self::vendorValid((string) $o['vendor']) && ! self::vendorJakarta((string) $o['vendor']), 'apa' => fn ($o) => true, 'semua' => fn ($o) => ! $o['pasif'], 'bayar' => fn ($o) => ! $o['pasif'] && $o['bayar'] && $o['boleh'], 'jkt' => fn ($o) => ! $o['pasif'] && $o['bayar'] && $o['jkt']] as $mode => $syarat) {
                $terakhirM = null;
                $jml = 0;
                $vm = [];
                foreach ($b['order'] as $oid => $o) {
                    if (! $syarat($o)) {
                        continue;
                    }
                    $jml++;
                    $vk = trim((string) $o['vendor']);
                    $tg = substr((string) $o['tgl'], 0, 10);
                    if ($vk !== '' && (! isset($vm[$vk]) || $tg > $vm[$vk])) {
                        $vm[$vk] = $tg; // tanggal pesanan terakhir per vendor/stokis
                    }
                    if ($terakhirM === null || $o['tgl'] > $terakhirM['tgl'] || ($o['tgl'] === $terakhirM['tgl'] && $o['id'] > $terakhirM['id'])) {
                        $terakhirM = $o + ['order_id' => $oid];
                    }
                }
                $varian[$mode] = [
                    'vend'     => $mode === 'bayar' ? $vm : [],
                    'jml'      => $jml,
                    'tgl'      => $terakhirM ? substr((string) $terakhirM['tgl'], 0, 10) : null,
                    'order_id' => $terakhirM['order_id'] ?? '',
                    'status'   => $terakhirM['status'] ?? '',
                    'vendor'   => $terakhirM['vendor'] ?? '',
                    'rumah'    => $terakhirM ? implode(', ', array_keys($terakhirM['rumah'])) : '',
                    'hari'     => $terakhirM && $terakhirM['tgl'] ? (int) Carbon::parse($terakhirM['tgl'])->startOfDay()->diffInDays($hariIni) : null,
                ];
            }
            // tanda BLOK dibaca dari pesanan terakhir apa pun
            $terakhir = null;
            foreach ($b['order'] as $oid => $o) {
                if ($terakhir === null || $o['tgl'] > $terakhir['tgl'] || ($o['tgl'] === $terakhir['tgl'] && $o['id'] > $terakhir['id'])) {
                    $terakhir = $o + ['order_id' => $oid];
                }
            }
            $manual = in_array(ltrim((string) $b['no_cab'], '0'), self::PENGECUALIAN_KELUAR, true);
            // Unit yang baru diblok di Shop (mis. 11/12/2026), setelah daftar Excel dibuat: tetap masuk daftar souvenir
            $tetapMasuk = in_array(ltrim((string) $b['no_cab'], '0'), self::PENGECUALIAN_MASUK, true);
            $hasil[] = [
                'nama'     => $b['nama'],
                'no_cab'   => $b['no_cab'],
                'nim'      => $b['nim'],
                'kelola'   => $b['kelola'],
                'kelompok' => $b['kelompok'],
                'role_shop' => implode(', ', array_keys($b['roles'] + array_fill_keys(self::rolesBersih($terakhir['croles'] ?? ''), true))),
                'ua_block' => ! $tetapMasuk && (! empty($b['ua_block']) || $manual),
                'alasan_blok' => $tetapMasuk ? '' : implode('; ', array_unique(array_merge(
                    $b['alasan'],
                    ! empty($b['ua_block']) ? ['Role Shop: ua_block'] : [],
                    $manual ? ['Pengecualian manual (catatan "ua block" di Excel)'] : [],
                    preg_match('/blo(c)?k/i', (string) ($terakhir['croles'] ?? '')) ? ['Customer Roles order: ' . $terakhir['croles']] : [],
                    preg_match('/blo(c)?k/i', (string) ($terakhir['status'] ?? '')) ? ['Status order: ' . $terakhir['status']] : []
                ))),
                'blok'     => false,
                'akun_aktif' => $tetapMasuk || (bool) array_filter(array_keys($b['roles']), fn ($rl) => preg_match(self::POLA_AKUN, $rl)),
                'vendor_um' => implode(' / ', $b['vendor_um']),
                'vs1'      => $b['vs1'],
                'vs2'      => $b['vs2'],
                'u'        => $b['u'],
                'shop'     => $b['shop'],
                'v'        => $varian,
            ];
        }

        foreach ($hasil as &$h) {
            $h['blok'] = $h['alasan_blok'] !== '';
        }
        unset($h);

        return $hasil;
    }

    public static function statusSouvenir(array $r, string $batas): string
    {
        if ($r['blok']) {
            return 'blok';
        }
        if (empty($r['akun_aktif'])) {
            return 'noakun';
        }
        if (($r['grup'] ?? '') === 'stokis' || ! empty($r['via_mitra'])
            || (self::PAKAI_MASUK_JAKARTA_LAMA && in_array(ltrim((string) ($r['no_cab'] ?? ''), '0'), self::MASUK_JAKARTA_LAMA, true))) {
            return 'layak';
        }
        if ($r['tgl'] === null) {
            return 'belum';
        }

        return $r['tgl'] >= $batas ? 'layak' : 'lama';
    }

    /** Role Shop yang dianggap akun unit aktif: ua_*, pua_*, dan ubogorN_* (mis. ubogor1_english = akun Stokis Bogor 1). */
    public const POLA_AKUN = '/^(p?ua|ubogor\d*)(_|\d|$)/i';

    public const LABEL_SOUVENIR = [
        'dasar' => 'Daftar souvenir (role ua/pua, tanpa ua_block, tanpa order lama)',
        'stokis' => 'Order ke stokis selain Jakarta (kapan pun)',
        'jakarta' => 'Hanya order ke Stokis Jakarta',
        'tanpa' => 'Belum pernah order sama sekali',
        'terlewat' => 'Hanya order ke Stokis Jakarta, terakhir sebelum batas (tidak masuk)',
        'layak' => 'Layak souvenir',
        'blok'  => 'BLOK di Shop',
        'noakun' => 'Akun Shop tidak aktif / tidak ditemukan',
        'lama'  => 'Tidak pesan > batas',
        'belum' => 'Belum pernah pesan',
    ];

    /** No Cab yang selalu dikeluarkan (bertanda "ua block" di Excel, tetapi role akun Shop-nya tampak normal). */
    /** Unit yang akun Shop-nya baru diblok (uablok, mis. 11/12/2026) setelah Excel Fix dibuat, tetapi tetap harus masuk daftar souvenir. */
    /**
     * Penempatan yang ditetapkan manual mengikuti Excel souvenir KLD27 (No Cab tanpa nol di depan => tujuan).
     * Tujuan: 'A' = Stokis Jakarta, 'P7' = Tidak Ada Order, atau kode stokis resmi (mis. 'KWG1').
     */
    public const PAKSA_STOKIS = [
        '2433' => 'P7',    // Taman Sari Residence (sheet Report Excel: Tidak ada Order)
        '675'  => 'P7',    // Renon (sheet Report Excel: Tidak ada Order)
        '4387' => 'A',     // Haji Nawi (sheet Report Excel: Stokis Jakarta)
        '5243' => 'A',     // Griya Restu Cikarang 2 (sebelumnya ikut PUA 2)
        '2437' => 'A',     // Cibanteng (sebelumnya Bandung 1)
        '819'  => 'A',     // Cililitan Besar (sebelumnya Bandung 1)
        '2829' => 'P7',    // Rancamanyar (sebelumnya Bandung 1)
        '4196' => 'KWG1',  // Karangjaya 06 (sebelumnya Karawang 2)
        '118' => 'A', // Barata Jaya (app: SBY -> Excel: Stokis Jakarta)
        '178' => 'A', // Reformasi (app: DPK -> Excel: Stokis Jakarta)
        '265' => 'A', // Ragajaya (Atsiri Permai) (app: DPK -> Excel: Stokis Jakarta)
        '268' => 'A', // Agave (app: P7 -> Excel: Stokis Jakarta)
        '294' => 'A', // Ciomas Kreteg (app: SRG1 -> Excel: Stokis Jakarta)
        '308' => 'A', // 30 Ilir (app: P7 -> Excel: Stokis Jakarta)
        '343' => 'A', // Kebantenan (app: PWK -> Excel: Stokis Jakarta)
        '449' => 'A', // Rawa Domba (app: BKS -> Excel: Stokis Jakarta)
        '489' => 'A', // Tegal Denpasar (app: SBY -> Excel: Stokis Jakarta)
        '513' => 'A', // Griya Kota Bekasi 2 (app: PWK -> Excel: Stokis Jakarta)
        '522' => 'A', // Pondok Afi 2 (app: PWK -> Excel: Stokis Jakarta)
        '527' => 'A', // Gas Alam Raya (app: DPK -> Excel: Stokis Jakarta)
        '553' => 'A', // Harapan Mulya Bekasi (app: PWK -> Excel: Stokis Jakarta)
        '560' => 'A', // Pejaten Barat (app: DPK -> Excel: Stokis Jakarta)
        '758' => 'A', // Batu Alam Jaya (app: YYK1 -> Excel: Stokis Jakarta)
        '760' => 'A', // Japos Raya (app: TNG1 -> Excel: Stokis Jakarta)
        '967' => 'A', // Jatimakmur Raya (app: DPK -> Excel: Stokis Jakarta)
        '988' => 'A', // Sukamelang (Perum Subang) (app: P7 -> Excel: Stokis Jakarta)
        '1218' => 'A', // Jambusari (app: P7 -> Excel: Stokis Jakarta)
        '1248' => 'A', // Jatiwangi (app: P7 -> Excel: Stokis Jakarta)
        '1399' => 'A', // Griya Sasmita (app: BGR -> Excel: Stokis Jakarta)
        '1553' => 'A', // Karanganyar 30 (app: P7 -> Excel: Stokis Jakarta)
        '1836' => 'A', // Ciluar (app: SRG1 -> Excel: Stokis Jakarta)
        '1849' => 'A', // Cibogo 07 (app: BGR3 -> Excel: Stokis Jakarta)
        '1853' => 'A', // Kalianyar (app: P7 -> Excel: Stokis Jakarta)
        '2123' => 'A', // Grand Permata Residence (app: PWK -> Excel: Stokis Jakarta)
        '2145' => 'A', // Mersi (app: YYK1 -> Excel: Stokis Jakarta)
        '2154' => 'A', // Cineumbeuy (app: P7 -> Excel: Stokis Jakarta)
        '2281' => 'A', // Surau Gadang 03 (app: DPK -> Excel: Stokis Jakarta)
        '2300' => 'A', // Muara Ciujung Barat (app: P7 -> Excel: Stokis Jakarta)
        '2306' => 'A', // Gunung Sarik (app: DPK -> Excel: Stokis Jakarta)
        '2361' => 'A', // Pasir Nangka (app: TNG3 -> Excel: Stokis Jakarta)
        '2409' => 'A', // Perwira (app: P7 -> Excel: Stokis Jakarta)
        '2522' => 'A', // Jaya Sampurna (app: P7 -> Excel: Stokis Jakarta)
        '2645' => 'A', // Suka Bakti (app: TNG3 -> Excel: Stokis Jakarta)
        '2839' => 'A', // Ciwaduk 09 (Temu Putih) (app: SRG1 -> Excel: Stokis Jakarta)
        '2858' => 'A', // Alam Tirta Lestari (app: SRG1 -> Excel: Stokis Jakarta)
        '2873' => 'A', // Kampung Menan (app: BGR2 -> Excel: Stokis Jakarta)
        '2874' => 'A', // Chrysant Boulevard (app: BGR2 -> Excel: Stokis Jakarta)
        '2906' => 'A', // Palasari (app: P7 -> Excel: Stokis Jakarta)
        '3074' => 'A', // Komarudin (app: CIL1 -> Excel: Stokis Jakarta)
        '3335' => 'A', // Tanjungsiang (app: P7 -> Excel: Stokis Jakarta)
        '3499' => 'A', // Turi Sriamur (app: PWK -> Excel: Stokis Jakarta)
        '3535' => 'A', // Jatinegara Indah (app: CIL1 -> Excel: Stokis Jakarta)
        '3664' => 'A', // Griya Cariu Indah (app: BGR2 -> Excel: Stokis Jakarta)
        '3784' => 'A', // Padurenan (app: DPK -> Excel: Stokis Jakarta)
        '3869' => 'A', // Kadugede (app: P7 -> Excel: Stokis Jakarta)
        '3889' => 'A', // Bungo Pasang (app: DPK -> Excel: Stokis Jakarta)
        '3891' => 'A', // Garawangi (app: P7 -> Excel: Stokis Jakarta)
        '3902' => 'A', // Purwawinangun (app: P7 -> Excel: Stokis Jakarta)
        '3924' => 'A', // Cimanglid (Subang) (app: P7 -> Excel: Stokis Jakarta)
        '3936' => 'A', // Bendungan (app: P7 -> Excel: Stokis Jakarta)
        '3975' => 'A', // Tukmudal 05 (app: P7 -> Excel: Stokis Jakarta)
        '4162' => 'A', // Puri Permai (app: TNG3 -> Excel: Stokis Jakarta)
        '4241' => 'A', // Cidokom (app: BGR3 -> Excel: Stokis Jakarta)
        '4331' => 'A', // Kemalaraja 05 (app: TNG3 -> Excel: Stokis Jakarta)
        '4375' => 'A', // Cukanggalih (app: TNG3 -> Excel: Stokis Jakarta)
        '4448' => 'A', // Gunung Pangilun (app: DPK -> Excel: Stokis Jakarta)
        '4449' => 'A', // Cinere Raya (app: DPK -> Excel: Stokis Jakarta)
        '4509' => 'A', // Penjaringan (app: TNG3 -> Excel: Stokis Jakarta)
        '4597' => 'A', // Curug-Sukabakti (app: TNG3 -> Excel: Stokis Jakarta)
        '4613' => 'A', // Jaya sampurna 2 (app: P7 -> Excel: Stokis Jakarta)
        '4855' => 'A', // Cituis (app: P7 -> Excel: Stokis Jakarta)
        '4926' => 'A', // Sasak Mauk Permai (app: TNG3 -> Excel: Stokis Jakarta)
        '4933' => 'A', // Segaran (app: BKS -> Excel: Stokis Jakarta)
        '5002' => 'A', // Soba (app: SGN -> Excel: Stokis Jakarta)
        '5046' => 'A', // Sukamanah (app: P7 -> Excel: Stokis Jakarta)
        '5135' => 'A', // Cikole Lembang (app: P7 -> Excel: Stokis Jakarta)
        '5137' => 'A', // Cibogo (Subang) (app: P7 -> Excel: Stokis Jakarta)
        '5159' => 'A', // Selomerto (app: P7 -> Excel: Stokis Jakarta)
        '5190' => 'A', // Jatibarang Lor 05 (app: CRB1 -> Excel: Stokis Jakarta)
        '5227' => 'A', // Mega Regency (app: P7 -> Excel: Stokis Jakarta)
        '5244' => 'A', // Fatih Tiga Putra (app: P7 -> Excel: Stokis Jakarta)
        '5253' => 'A', // Coco Garden (app: P7 -> Excel: Stokis Jakarta)
        '5257' => 'A', // Green Cibarusah Residence (app: P7 -> Excel: Stokis Jakarta)
        '5260' => 'A', // Nagrak Cianjur 18 (app: P7 -> Excel: Stokis Jakarta)
        '5296' => 'A', // Soklat (app: P7 -> Excel: Stokis Jakarta)
        '2331' => 'BGR', // Mekarwangi (app: P7 -> Excel: Stokis Bogor 1)
        '2439' => 'BGR', // Situ Gede (app: A -> Excel: Stokis Bogor 1)
        '2546' => 'BGR', // Taman Tirta Cimanggu (app: P7 -> Excel: Stokis Bogor 1)
        '2664' => 'BGR', // Bogor Kemang Residence (app: A -> Excel: Stokis Bogor 1)
        '2797' => 'BGR', // Pondok Bahar (app: TNG1 -> Excel: Stokis Bogor 1)
        '2852' => 'BGR', // Citaringgul (app: P7 -> Excel: Stokis Bogor 1)
        '3789' => 'BGR', // Johar Raya Cimanggu (app: P7 -> Excel: Stokis Bogor 1)
        '4041' => 'BGR', // Sharwa Ciampea (app: P7 -> Excel: Stokis Bogor 1)
        '4152' => 'BGR', // Sukaharja Ciomas (app: P7 -> Excel: Stokis Bogor 1)
        '5059' => 'BGR', // Cilebut Garden (app: P7 -> Excel: Stokis Bogor 1)
        '393' => 'BGR2', // Tipar Cakung (app: P7 -> Excel: Stokis Bogor 2)
        '2188' => 'BGR2', // Tipar Cakung 2 (app: P7 -> Excel: Stokis Bogor 2)
        '3609' => 'BGR2', // Dj Sukapura (app: P7 -> Excel: Stokis Bogor 2)
        '3678' => 'BGR2', // Hj. Oyar (app: P7 -> Excel: Stokis Bogor 2)
        '4675' => 'BGR2', // Tegal Putat (app: P7 -> Excel: Stokis Bogor 2)
        '4982' => 'BGR2', // Pesona Kahuripan 8 (app: A -> Excel: Stokis Bogor 2)
        '102' => 'BGR3', // Pondok Kacang (app: TNG1 -> Excel: Stokis Bogor 3)
        '4352' => 'BGR3', // Puri Harmoni 8 (app: A -> Excel: Stokis Bogor 3)
        '5020' => 'BGR3', // Perum Taman Sekar Tanjung (app: A -> Excel: Stokis Bogor 3)
        '5323' => 'BGR3', // Ashoka Jampang (app: P7 -> Excel: Stokis Bogor 3)
        '192' => 'BKS', // Taman Harapan Baru (app: A -> Excel: Stokis Bekasi 1)
        '203' => 'BKS', // Mutiara Gading Riviera (app: A -> Excel: Stokis Bekasi 1)
        '213' => 'BKS', // Bekasi Jaya Indah (app: A -> Excel: Stokis Bekasi 1)
        '421' => 'BKS', // Villa Gading Harapan 5 (app: A -> Excel: Stokis Bekasi 1)
        '837' => 'BKS', // Griya Satria Pesona (app: A -> Excel: Stokis Bekasi 1)
        '1162' => 'BKS', // Taruma Jaya (app: A -> Excel: Stokis Bekasi 1)
        '1183' => 'BKS', // Kutoarjo 05 (Wirotaman) (app: YYK1 -> Excel: Stokis Bekasi 1)
        '1374' => 'BKS', // Deperla 45 (app: A -> Excel: Stokis Bekasi 1)
        '1395' => 'BKS', // Bumi Setia Insani (app: A -> Excel: Stokis Bekasi 1)
        '1592' => 'BKS', // Cigelam (app: PWK -> Excel: Stokis Bekasi 1)
        '1602' => 'BKS', // Sangubanyu 01 (app: YYK1 -> Excel: Stokis Bekasi 1)
        '2796' => 'BKS', // Srimahi (app: A -> Excel: Stokis Bekasi 1)
        '2996' => 'BKS', // Amara Rachma (app: A -> Excel: Stokis Bekasi 1)
        '3337' => 'BKS', // Logam Bangun Setia (app: A -> Excel: Stokis Bekasi 1)
        '3816' => 'BKS', // Tegal Gede (app: A -> Excel: Stokis Bekasi 1)
        '4323' => 'BKS', // Srimahi 2 (app: A -> Excel: Stokis Bekasi 1)
        '769' => 'CIL1', // Darmawangsa Residence (app: BKS -> Excel: Stokis Cilincing 1)
        '809' => 'DPK', // Bukit Sawangan Indah (BSI) (app: BGR3 -> Excel: Stokis Depok 1)
        '1783' => 'DPK', // Bojong Baru (app: BGR -> Excel: Stokis Depok 1)
        '1993' => 'DPK', // Kalisuren (app: BGR -> Excel: Stokis Depok 1)
        '2644' => 'DPK', // Kair Ragunan (app: A -> Excel: Stokis Depok 1)
        '2696' => 'DPK', // Sawangan Elok (app: BGR -> Excel: Stokis Depok 1)
        '4974' => 'DPK', // Bukit Pamulang Indah (app: BGR3 -> Excel: Stokis Depok 1)
        '2215.1' => 'KNG', // Bojong (Kuningan) (app: P7 -> Excel: Stokis Kuningan 1)
        '2448' => 'KNG', // Kuningan (app: P7 -> Excel: Stokis Kuningan 1)
        '3033' => 'KNG', // Gereba (app: P7 -> Excel: Stokis Kuningan 1)
        '3900' => 'KNG', // Ancaran (app: P7 -> Excel: Stokis Kuningan 1)
        '3923' => 'KNG', // Kalapa Gunung (app: P7 -> Excel: Stokis Kuningan 1)
        '1287' => 'KWG1', // Permata Cikarang Timur (app: BKS -> Excel: Stokis Karawang 1)
        '2428' => 'KWG1', // Pasirtalaga (app: A -> Excel: Stokis Karawang 1)
        '3857' => 'KWG1', // Mekarmaya (app: P7 -> Excel: Stokis Karawang 1)
        '4094' => 'KWG1', // Jatiragas (app: P7 -> Excel: Stokis Karawang 1)
        '4955' => 'KWG1', // Blanakan (app: P7 -> Excel: Stokis Karawang 1)
        '5147' => 'KWG1', // Ciasem Girang (app: P7 -> Excel: Stokis Karawang 1)
        '5324' => 'KWG1', // Tanjungjaya (app: P7 -> Excel: Stokis Karawang 1)
        '187' => 'P7', // Kancil (app: A -> Excel: Tidak Ada Order)
        '438' => 'P7', // Kalisari Raya (app: DPK -> Excel: Tidak Ada Order)
        '472' => 'P7', // Kalideres (app: A -> Excel: Tidak Ada Order)
        '500' => 'P7', // Raya Joglo (app: TNG1 -> Excel: Tidak Ada Order)
        '593' => 'P7', // Pasar Segar Graha Raya (app: TNG1 -> Excel: Tidak Ada Order)
        '672' => 'P7', // Garden City Residence (app: TNG3 -> Excel: Tidak Ada Order)
        '691' => 'P7', // Duri Kosambi Raya (app: TNG1 -> Excel: Tidak Ada Order)
        '774' => 'P7', // Taman Cikarang Indah 1 (app: BKS -> Excel: Tidak Ada Order)
        '1379' => 'P7', // Fortune Graha Raya (app: A -> Excel: Tidak Ada Order)
        '1628' => 'P7', // Citayem Grande Hills (app: DPK -> Excel: Tidak Ada Order)
        '1788.1' => 'P7', // Permata Regency 2 (Gelam Jaya) (app: TNG3 -> Excel: Tidak Ada Order)
        '1821' => 'P7', // Brimob Kedaung (app: A -> Excel: Tidak Ada Order)
        '2158' => 'P7', // Tabing Banda Gadang (app: DPK -> Excel: Tidak Ada Order)
        '2229' => 'P7', // Balungbang Jaya (app: BGR -> Excel: Tidak Ada Order)
        '2386' => 'P7', // Dwiputera (app: TNG1 -> Excel: Tidak Ada Order)
        '2593' => 'P7', // Banuaran (app: DPK -> Excel: Tidak Ada Order)
        '3008' => 'P7', // Gading Serpong (app: A -> Excel: Tidak Ada Order)
        '3011' => 'P7', // Perigi Sawangan (app: DPK -> Excel: Tidak Ada Order)
        '3028' => 'P7', // Cipancuh (app: A -> Excel: Tidak Ada Order)
        '3292' => 'P7', // Teluk Kabung Utara (app: A -> Excel: Tidak Ada Order)
        '3305' => 'P7', // Salihara (app: TNG1 -> Excel: Tidak Ada Order)
        '3570' => 'P7', // Ampang (app: DPK -> Excel: Tidak Ada Order)
        '3742' => 'P7', // Mega Pesona (app: A -> Excel: Tidak Ada Order)
        '4185' => 'P7', // Sukabares (app: BGR -> Excel: Tidak Ada Order)
        '4221' => 'P7', // Bagendung (app: BGR -> Excel: Tidak Ada Order)
        '4353' => 'P7', // Pesona Indah Dramaga (app: A -> Excel: Tidak Ada Order)
        '4814' => 'P7', // Pasir Kuda (Jabaru 2) (app: BGR -> Excel: Tidak Ada Order)
        '5188' => 'P7', // PSP Daon Rajeg (app: TNG3 -> Excel: Tidak Ada Order)
        '4521' => 'PWK', // Nagri Tengah (app: P7 -> Excel: Stokis Purwakarta 1)
        '4962' => 'PWK', // Nagri Kidul (app: P7 -> Excel: Stokis Purwakarta 1)
        '4963' => 'PWK', // Kadumekar (app: P7 -> Excel: Stokis Purwakarta 1)
        '1383' => 'SBY', // Banjaran (Kediri) (app: A -> Excel: Stokis Surabaya)
        '2149' => 'SBY', // Banjararum 08 (app: A -> Excel: Stokis Surabaya)
        '4586' => 'SBY', // Permata Biru (app: P7 -> Excel: Stokis Surabaya)
        '4908' => 'SBY', // Tulusrejo 12 (Bunga Cengkeh) (app: A -> Excel: Stokis Surabaya)
        '1185' => 'SKB1', // Karangtengah (Sukabumi) (app: P7 -> Excel: Stokis Sukabumi 1)
        '1241' => 'SKB1', // Cibatu (Cisaat) (app: P7 -> Excel: Stokis Sukabumi 1)
        '3225' => 'SKB1', // Lembursitu (app: P7 -> Excel: Stokis Sukabumi 1)
        '4516' => 'SRG1', // Situ Terate (app: SRG2 -> Excel: Stokis Serang 1)
        '4426' => 'SRG2', // Toyomerto (app: P7 -> Excel: Stokis Serang 2)
        '4435' => 'SRG2', // Pasuluhan (app: P7 -> Excel: Stokis Serang 2)
        '5175' => 'SRG2', // Cigoong Serang (app: P7 -> Excel: Stokis Serang 2)
        '626' => 'TNG1', // Kutoarjo 01 (app: BKS -> Excel: Stokis Tangerang 1)
        '494' => 'TNG3', // Permata Tangerang (app: A -> Excel: Stokis Tangerang 3)
        '4739' => 'TNG3', // Bukit Tiara (app: P7 -> Excel: Stokis Tangerang 3)
        '4977' => 'TNG3', // Rajeg Asri (app: P7 -> Excel: Stokis Tangerang 3)
    ];

    public const PENGECUALIAN_MASUK = ['143', '224', '229', '308', '2839', '2873', '2874', '3814', '3999', '2682', '3923', '4855', '5149', '5355', '2240', '2667', '3292'];

    /** Unit yang hanya order ke Stokis Jakarta sebelum batas 3 bulan, tetapi di Excel Fix tetap masuk (sheet Stokis Jakarta). */
    /** false = batas 3 bulan murni untuk grup Stokis Jakarta (tanpa pengecualian); true = 12 unit di bawah tetap masuk seperti Excel. */
    public const PAKAI_MASUK_JAKARTA_LAMA = true;

    public const MASUK_JAKARTA_LAMA = ['74', '1208', '2000', '2230', '2240', '2402', '2667', '3292', '3848', '4477', '4540', '4561'];

    public const PENGECUALIAN_KELUAR = [
        // catatan "ua block" di Sheet4 Excel Fix (role Shop bulan November masih normal)
        '571', '2669', '2683', '2707', '2712', '2765', '2908', '3602', '3756', '3801', '3833', '3957', '4072', '4097', '4257', '4380', '4638', '4998', '5115', '5144', '5206', '5279',
        // catatan "subscribe / closed" di Sheet4 Excel Fix
        '2813',
    ];

    /** Daftar resmi stokis: kode SKU => [nama, status] (dari Bapak). */
    public const DAFTAR_STOKIS = [
        'PUA1' => ['PUA 1', 'Active'], 'PUA2' => ['PUA 2', 'Active'], 'PUA3' => ['PUA 3', 'Active'],
        'BDG1' => ['Stokis Bandung 1', 'Active'], 'BDG2' => ['Stokis Bandung 2', 'Active'], 'BKS' => ['Stokis Bekasi 1', 'Active'],
        'BGR' => ['Stokis Bogor 1', 'Active'], 'BGR2' => ['Stokis Bogor 2', 'Active'], 'CIL1' => ['Stokis Cilincing 1', 'Active'],
        'CRB1' => ['Stokis Cirebon 1', 'Active'], 'DPR1' => ['Stokis Denpasar 1', 'Vacuum'], 'DPK' => ['Stokis Depok 1', 'Active'],
        'IDM' => ['Stokis Indramayu 1', 'Active'], 'KWG1' => ['Stokis Karawang 1', 'Active'], 'KWG2' => ['Stokis Karawang 2', 'Active'],
        'KNG' => ['Stokis Kuningan 1', 'Active'], 'PKL1' => ['Stokis Pekalongan 1', 'Active'], 'PWK' => ['Stokis Purwakarta 1', 'Active'],
        'SMG' => ['Stokis Semarang', 'Active'], 'SRG1' => ['Stokis Serang 1', 'Active'], 'SRG2' => ['Stokis Serang 2', 'Active'],
        'SGN' => ['Stokis Sragen', 'Active'], 'SNG' => ['Stokis Subang 1', 'Closed'], 'SKB1' => ['Stokis Sukabumi 1', 'Active'],
        'SKB2' => ['Stokis Sukabumi 2', 'Active'], 'SBY' => ['Stokis Surabaya', 'Active'], 'TNG1' => ['Stokis Tangerang 1', 'Active'],
        'TNG2' => ['Stokis Tangerang 2', 'Closed'], 'TNG3' => ['Stokis Tangerang 3', 'Active'], 'YYK' => ['Stokis Yogyakarta', 'Closed'],
        'YYK1' => ['Stokis Yogyakarta 1', 'Active'], 'BGR3' => ['Stokist Bogor 3', 'Active'],
    ];

    private static function kunciStokis(string $v): string
    {
        $k = strtolower(trim($v));
        $k = preg_replace('/pengelola unit aktif khusus/', 'pua', $k);
        $k = preg_replace('/\bstokis[t]?\b/', '', $k);
        $k = preg_replace('/\byogya\b/', 'yogyakarta', $k);
        $k = preg_replace('/\s+0$/', '', trim($k)); // "SURABAYA 0" = Surabaya
        $k = preg_replace('/[^a-z0-9]+/', '', $k);

        return $k;
    }

    /** Vendor Shop -> kode stokis di daftar resmi (null bila tidak ada di daftar, mis. Jakarta). */
    public static function kodeStokisResmi(string $vendor): ?string
    {
        static $peta = null;
        if ($peta === null) {
            $peta = [];
            foreach (self::DAFTAR_STOKIS as $kode => [$nama]) {
                $peta[self::kunciStokis($nama)] = $kode;
            }
            $peta['bogor'] = 'BGR';       // "Stokis Bogor" tanpa angka
            $peta['depok'] = 'DPK';
            $peta['bekasi'] = 'BKS';
        }

        return $peta[self::kunciStokis($vendor)] ?? null;
    }

    /**
     * Vendor Shop yang berformat "321401 - Stokis Purwakarta 1 - Stokis Purwakarta 1" dibersihkan:
     * potongan angka (ID) dibuang, lalu dipakai potongan TERAKHIR yang cocok dengan daftar resmi stokis.
     * Bila tidak ada yang cocok, nilai asli dikembalikan.
     */
    public static function bersihkanVendor(string $vendor): string
    {
        $v = trim($vendor);
        if (! str_contains($v, ' - ')) {
            return $v;
        }
        $bagian = array_values(array_filter(array_map('trim', explode(' - ', $v)), fn ($b) => $b !== '' && ! ctype_digit($b)));
        foreach (array_reverse($bagian) as $b) {
            if (self::kodeStokisResmi($b) !== null) {
                return $b;
            }
        }

        return $v;
    }

    /** Nama vendor Shop -> penulisan di Excel souvenir (DEPOK 1 -> Stokis Depok 1, Pengelola Unit Aktif Khusus 1 -> PUA 1, SURABAYA 0 -> Stokis Surabaya). */
    public static function namaStokis(string $v): string
    {
        $v = trim($v);
        if ($v === '') {
            return '';
        }
        if (preg_match('/^pengelola unit aktif khusus\s*(\d+)$/i', $v, $m)) {
            return 'PUA ' . $m[1];
        }
        if (preg_match('/^([A-Za-z ]+?)\s+(\d+)$/', $v, $m)) {
            $kota = ucwords(strtolower(trim($m[1])));
            $kota = ['Yogyakarta' => 'Yogya'][$kota] ?? $kota;
            return 'Stokis ' . $kota . ((int) $m[2] === 0 ? '' : ' ' . (int) $m[2]);
        }
        return $v;
    }

    /** Nama vendor sah = mengandung huruf. Isian sampah seperti "'-" atau "-" bukan stokis. */
    public static function vendorValid(string $v): bool
    {
        return (bool) preg_match('/\pL/u', $v);
    }

    /** Vendor pesanan terakhir termasuk Jakarta / Logistik? (dugaan aturan sheet "Stokis Jakarta") */
    public static function vendorJakarta(string $v): bool
    {
        return (bool) preg_match('/jakarta|logistik/i', $v);
    }

    /**
     * Pengelompokan unit untuk souvenir (grup stokis / jakarta / tanpa + status souvenir), persis yang dipakai halaman Rekap Unit Aktif.
     * Dipisah supaya modul Souvenir memakai hasil yang SAMA dengan Rekap Unit Aktif dan export Excelnya.
     *
     * @param  array  $semua  hasil dataRekap()['data']
     * @param  string $mode   'bayar' (default halaman), 'semua', 'jkt'
     * @param  string $batas  tanggal batas pesanan (Y-m-d)
     */
    public function hitungKelompokSouvenir(array $semua, string $mode, string $batas): array
    {
        foreach ($semua as &$r) {
            $r = array_merge($r, $r['v'][$mode]);
        }
        unset($r);

        // Stokis (daftar resmi) tempat unit memesan dalam batas (pesanan sudah dibayar, tanpa DLC/EBT/LG)
        foreach ($semua as &$r) {
            $kodeList = [];
            foreach (($r['v']['bayar']['vend'] ?? []) as $vn => $tg) {
                // stokis selain Jakarta: pesanan kapan pun tetap dihitung (batas bulan hanya berlaku untuk Stokis Jakarta)
                if (($kd = self::kodeStokisResmi((string) $vn)) !== null) {
                    $kodeList[$kd] = true;
                }
            }
            $r['stokis_kode'] = array_keys($kodeList);
        }
        unset($r);

        // Pembelahan daftar dasar menurut pesanan sendiri (sudah dibayar, tanpa DLC/EBT/LG, bukan pasif) sejak $batas:
        //  stokis  = ada pesanan ke stokis selain Jakarta
        //  jakarta = ada pesanan, tetapi hanya lewat Stokis Jakarta
        //  tanpa   = tidak ada pesanan sama sekali
        foreach ($semua as &$r) {
            $tglBayar = (string) ($r['v']['bayar']['tgl'] ?? '');
            $tglStok = (string) ($r['v']['stok']['tgl'] ?? '');
            if ($tglBayar === '') {
                $r['grup'] = 'tanpa';       // belum pernah ada pesanan sah sama sekali
            } elseif ($tglStok !== '') {
                $r['grup'] = 'stokis';      // pernah order ke stokis selain Jakarta (kapan pun): masuk
            } elseif ($tglBayar < $batas && trim((string) ($r['v']['bayar']['vendor'] ?? '')) !== ''
                && ! (self::PAKAI_MASUK_JAKARTA_LAMA && in_array(ltrim((string) ($r['no_cab'] ?? ''), '0'), self::MASUK_JAKARTA_LAMA, true))) {
                $r['grup'] = 'terlewat';    // pesanan terakhir ke Stokis Jakarta (vendor tertulis) dan sebelum batas: tidak masuk ke mana-mana
            } else {
                // termasuk pesanan tanpa nama vendor (Excel menaruhnya di sheet Stokis Jakarta): tidak kena batas bulan
                $r['grup'] = 'jakarta';
            }
        }
        unset($r);

        // Unit sesama mitra (NIM sama, kelompok sama; NIM PUW001 dikecualikan) berbagi pesanan: bila satu unit tidak punya
        // pesanan dalam batas, pesanan terakhir unit lain milik mitra yang sama dipakai (sesuai contoh Excel: "satu mitra dengan unit ...").
        $kunciNim = fn ($n) => trim((string) explode(' - ', (string) $n)[0]);
        $grupMitra = [];
        foreach ($semua as $i => $r0) {
            $n = $kunciNim($r0['nim']);
            if ($n !== '' && strtoupper($n) !== 'PUW001') {
                $grupMitra[$r0['kelompok'] . '|' . $n][] = $i;
            }
        }
        foreach ($semua as $i => $r0) {
            $semua[$i]['via'] = '';
            $semua[$i]['stokis_vendor'] = (string) ($r0['v']['stok']['vendor'] ?? '');
            $semua[$i]['stokis_via'] = '';
        }
        foreach ($grupMitra as $idxs) {
            if (count($idxs) < 2) {
                continue;
            }
            foreach ($idxs as $i) {
                $own = (string) ($semua[$i]['tgl'] ?? '');
                if (($own === '' || $own < $batas) && ($semua[$i]['grup'] ?? '') !== 'stokis') {
                    $best = null;
                    $vendorSib = [];
                    foreach ($idxs as $j) {
                        $t = (string) ($semua[$j]['tgl'] ?? '');
                        if ($j !== $i && $t !== '' && $t >= $batas) {
                            $vendorSib[strtoupper(trim((string) $semua[$j]['vendor']))] = true;
                            if ($best === null || $t > (string) $semua[$best]['tgl']) {
                                $best = $j;
                            }
                        }
                    }
                    // Hanya dipakai bila unit sesama mitra memakai SATU stokis yang sama (kalau beda-beda = ambigu, tidak ditebak)
                    if ($best !== null && count($vendorSib) === 1) {
                        foreach (['tgl', 'order_id', 'status', 'vendor', 'rumah', 'hari'] as $f) {
                            $semua[$i][$f] = $semua[$best][$f];
                        }
                        $semua[$i]['via'] = $semua[$best]['nama'] . ' (' . $semua[$best]['no_cab'] . ')';
                    }
                }
                if ($semua[$i]['stokis_vendor'] === '') {
                    $bestS = null;
                    $stokSib = [];
                    foreach ($idxs as $j) {
                        $t = (string) ($semua[$j]['v']['stok']['tgl'] ?? '');
                        if ($j !== $i && $t !== '') {
                            $stokSib[strtoupper(trim((string) $semua[$j]['v']['stok']['vendor']))] = true;
                            if ($bestS === null || $t > (string) $semua[$bestS]['v']['stok']['tgl']) {
                                $bestS = $j;
                            }
                        }
                    }
                    if ($bestS !== null && count($stokSib) === 1) {
                        $semua[$i]['stokis_vendor'] = (string) $semua[$bestS]['v']['stok']['vendor'];
                        $semua[$i]['stokis_via'] = $semua[$bestS]['nama'] . ' (' . $semua[$bestS]['no_cab'] . ')';
                    }
                }
            }
        }

        // Unit yang pesanan terakhirnya sendiri sebelum batas, tetapi unit sesama mitra (NIM sama, satu stokis yang sama) memesan dalam batas,
        // tetap masuk (sesuai Excel contoh: "satu mitra dengan unit ..."). Unit yang belum pernah order tidak meminjam pesanan.
        foreach ($semua as &$r) {
            if (($r['grup'] ?? '') === 'terlewat' && ($r['via'] ?? '') !== '') {
                $r['grup'] = (($r['stokis_via'] ?? '') !== '' || trim((string) ($r['stokis_vendor'] ?? '')) !== '') ? 'stokis' : 'jakarta';
            }
        }
        unset($r);

        // Satu mitra, banyak unit: bila minimal satu unit milik mitra yang sama sudah masuk daftar (akun aktif, bukan BLOK, bukan 'terlewat'; termasuk yang pesanannya belum tercatat sah), semua unit lain milik mitra itu yang masih "terlewat" ikut masuk (mendapat kalender).
        foreach ($grupMitra as $idxs) {
            if (count($idxs) < 2) {
                continue;
            }
            $donor = null;
            foreach ($idxs as $j) {
                if (($semua[$j]['grup'] ?? '') !== 'terlewat' && empty($semua[$j]['blok']) && empty($semua[$j]['ua_block']) && ! empty($semua[$j]['akun_aktif'])) {
                    if ($donor === null || (string) ($semua[$j]['tgl'] ?? '') > (string) ($semua[$donor]['tgl'] ?? '')) {
                        $donor = $j;
                    }
                }
            }
            if ($donor === null) {
                continue;
            }
            foreach ($idxs as $i) {
                if ($i !== $donor && ($semua[$i]['grup'] ?? '') === 'terlewat') {
                    $semua[$i]['grup'] = (($semua[$i]['stokis_via'] ?? '') !== '' || trim((string) ($semua[$i]['stokis_vendor'] ?? '')) !== '') ? 'stokis' : 'jakarta';
                    $semua[$i]['via_mitra'] = true;
                    if (($semua[$i]['via'] ?? '') === '') {
                        $semua[$i]['via'] = $semua[$donor]['nama'] . ' (' . $semua[$donor]['no_cab'] . ')';
                    }
                }
            }
        }

        // Dasar utama: semua unit aktif dan bukan BLOK mendapat souvenir. Yang tidak punya pesanan dalam batas bulan
        // (pesanan terakhirnya terlalu lama) tetap diberi, dengan catatan "tidak ada orderan" (kelompok Tidak Ada Order).
        foreach ($semua as &$r) {
            if (($r['grup'] ?? '') === 'terlewat') {
                $r['grup'] = 'tanpa';
                $r['tanpa_lama'] = true;
            }
        }
        unset($r);

        foreach ($semua as &$r) {
            $r['souv'] = self::statusSouvenir($r, $batas);
        }
        unset($r);

        return $semua;
    }

    /**
     * Bagi unit yang sudah dikelompokkan menjadi sheet stokis / jakarta / tidak (tuple [baris, punya, vendor]) dan daftar yang dikeluarkan.
     *
     * @return array{0: array, 1: array}
     */
    public function kelompokSouvenir(array $semua): array
    {
        $keluar = [['No', 'No Cab', 'biMBA AIUEO Unit', 'Kelompok', 'NIM', 'Dikeluarkan karena', 'Alasan BLOK', 'Roles di Shop']];
        $sheet = ['stokis' => [], 'jakarta' => [], 'tidak' => []];
        foreach ($semua as $r) {
            if (empty($r['akun_aktif']) || ! empty($r['blok'])) {
                $keluar[] = [count($keluar), (string) $r['no_cab'], $r['nama'], $r['kelompok'], $r['nim'], ! empty($r['blok']) ? 'BLOK' : 'Akun Shop tidak aktif (tanpa role ua/pua)', $r['alasan_blok'] ?? '', $r['role_shop'] ?? ''];
                continue;
            }
            if (($r['grup'] ?? '') === 'terlewat') {
                $keluar[] = [count($keluar), (string) $r['no_cab'], $r['nama'], $r['kelompok'], $r['nim'], 'Pesanan terakhir sebelum batas (tidak masuk ke sheet mana pun)', '', $r['role_shop'] ?? ''];
                continue;
            }
            // unit tanpa pesanan sendiri tetapi unit sesama mitra memesan lewat stokis: ikut sheet Stokis (seperti catatan "satu mitra dengan unit ..." di Excel)
            $punya = in_array($r['grup'] ?? '', ['stokis', 'jakarta'], true)
                || (($r['stokis_via'] ?? '') !== '' && trim((string) ($r['stokis_vendor'] ?? '')) !== '');
            $vend  = (string) ($r['vendor'] ?? '');
            // Ada pesanan ke stokis (bukan Jakarta) = sheet Stokis, dengan Nama Stokis dari pesanan stokis terakhir; hanya Jakarta = sheet Jakarta
            $stokisV = (string) ($r['stokis_vendor'] ?? '');
            if (! self::vendorValid($stokisV)) {
                $stokisV = '';
            }
            if ($punya && $stokisV === '' && ! self::vendorValid($vend)) {
                // vendor pesanan hanya isian sampah ("'-"): pakai Vendor Stokis 1/2 di Unit Kemitraan bila cocok dengan daftar resmi, jika tidak = Stokis Jakarta
                foreach ([(string) ($r['vs1'] ?? ''), (string) ($r['vs2'] ?? '')] as $cand) {
                    $cand = self::bersihkanVendor($cand);
                    if (self::vendorValid($cand) && self::kodeStokisResmi($cand) !== null) {
                        $stokisV = $cand;
                        break;
                    }
                }
                if ($stokisV === '') {
                    $vend = 'Stokis Jakarta';
                }
            }
            $paksa = self::PAKSA_STOKIS[ltrim((string) $r['no_cab'], '0')] ?? null;
            if ($paksa === 'P7') {
                $punya = false;
            } elseif ($paksa !== null) {
                $punya = true;
                $stokisV = '';
                $vend = $paksa === 'A' ? 'Stokis Jakarta' : (self::DAFTAR_STOKIS[$paksa][0] ?? 'Stokis Jakarta');
                if ($paksa !== 'A' && isset(self::DAFTAR_STOKIS[$paksa])) {
                    $stokisV = $vend;
                }
            }
            $grup  = ! $punya ? 'tidak' : ($stokisV !== '' ? 'stokis' : (self::vendorJakarta($vend) ? 'jakarta' : 'stokis'));
            if ($grup === 'stokis' && $stokisV !== '') {
                $vend = $stokisV;
            }
            $sheet[$grup][] = [$r, $punya, $vend];
        }

        return [$sheet, $keluar];
    }

    /**
     * Daftar penerima souvenir per stokis (untuk modul Souvenir), memakai data & aturan yang sama dengan Rekap Unit Aktif.
     * Setting sama dengan tampilan bawaan halaman: pesanan dibayar, batas 3 bulan.
     *
     * @return array{waktu:string, unit:array<int,array>, keluar:int}
     */
    public function daftarSouvenirStokis(string $kelompok = 'YPAI', bool $segarkan = false): array
    {
        $cache = $this->dataRekap($segarkan);
        $semua = $cache['data'];
        $batas = Carbon::now()->subMonths(3)->startOfMonth()->format('Y-m-d');
        $semua = $this->hitungKelompokSouvenir($semua, 'bayar', $batas);
        if ($kelompok !== 'SEMUA') {
            $semua = array_values(array_filter($semua, fn ($r) => $r['kelompok'] === $kelompok));
        }

        [$sheet] = $this->kelompokSouvenir($semua);

        $unit = [];
        $total = 0;
        foreach (['stokis', 'jakarta', 'tidak'] as $grup) {
            foreach ($sheet[$grup] as [$r, $punya, $vend]) {
                $total++;
                $u = $r['u'] ?? [];
                $catatanVendor = '';
                if ($grup === 'jakarta') {
                    $nama = 'Stokis Jakarta';
                    $kode = 'A';
                } elseif ($grup === 'tidak') {
                    $nama = 'Tidak Ada Order';
                    $kode = 'P7';
                } else {
                    $vend = self::bersihkanVendor((string) $vend);
                    $nama = self::namaStokis($vend) ?: self::bersihkanVendor((string) ($r['vs1'] ?? ''));
                    $kode = self::kodeStokisResmi($vend) ?? self::kodeStokisResmi($nama);
                    if ($kode === null) {
                        // vendor tidak ada di daftar resmi stokis (mis. "Stokis TK", "English biMBA"): bukan stokis, sama seperti Excel = Stokis Jakarta
                        $catatanVendor = 'Vendor "' . ($vend !== '' ? $vend : $nama) . '" tidak ada di daftar stokis resmi, dimasukkan ke Stokis Jakarta';
                        $nama = 'Stokis Jakarta';
                        $kode = 'A';
                    }
                }
                $unit[] = [
                    'id_record'   => (string) ($u['id_record'] ?? '') !== '' ? (string) $u['id_record'] : 'NC' . $r['no_cab'],
                    'no_cab'      => (string) $r['no_cab'],
                    'nama_unit'   => $r['nama'],
                    'jenis_unit'  => $u['jenis'] ?? null,
                    'status_unit' => $u['ops'] ?? null,
                    'no_telp'     => $u['telp'] ?? null,
                    'alamat'      => $u['alamat'] ?? null,
                    'kab_kota'    => $u['kab'] ?? null,
                    'provinsi'    => $u['prov'] ?? null,
                    'kode_stokis' => $kode,
                    'nama_stokis' => $nama !== '' ? $nama : 'Tanpa Nama Stokis',
                    // alasan penempatan (hanya untuk pemeriksaan di modul Souvenir; tidak disimpan ke database)
                    'info'        => [
                        'grup'           => $grup,
                        'catatan'        => $catatanVendor,
                        'vendor_pesanan' => (string) ($r['vendor'] ?? ''),
                        'tgl_pesanan'    => (string) ($r['tgl'] ?? ''),
                        'stokis_vendor'  => (string) ($r['stokis_vendor'] ?? ''),
                        'stokis_via'     => (string) ($r['stokis_via'] ?? ''),
                        'via'            => (string) ($r['via'] ?? ''),
                        'vs1'            => (string) ($r['vs1'] ?? ''),
                        'vs2'            => (string) ($r['vs2'] ?? ''),
                        'nim'            => (string) ($r['nim'] ?? ''),
                    ],
                ];
            }
        }

        return ['waktu' => $cache['waktu'] ?? '', 'unit' => $unit, 'jumlah' => $total];
    }

    /**
     * Export mengikuti contoh Excel souvenir KLD27. Hanya unit dengan akun Shop aktif (role ua*) dan bukan BLOK.
     * - "Stokis Akt, PUA, Stokis Psf.": pesanan terakhir (bayar, 3 bln) BUKAN dari Jakarta
     * - "Stokis Jakarta": pesanan terakhir dari Jakarta / Logistik
     * - "Tidak Ada Order": tidak ada pesanan dalam batas bulan
     * Kolom pembanding di kanan (huruf miring "[cek]") dipakai untuk mencocokkan dengan Excel contoh.
     */
    private function exportSouvenir(array $semua, string $batas)
    {
        $kolom = ['No', 'ID Record', 'No Cab', 'biMBA AIUEO Unit', 'Status', 'Ops', 'ID', 'first_name', 'last_name', 'roles', 'No Telp Unit', 'Alamat Unit', 'Rt', 'Rw', 'Provinsi', 'Kab/Kota', 'Kecamatan', 'Kel/Desa', 'Kode Pos', 'Rumus Acuan', 'Qty KLD27', 'Nama Stokis', 'Ceklist',
            '[cek] Vendor Pesanan Terakhir', '[cek] Tgl Pesanan Terakhir', '[cek] ID Pesan', '[cek] Vendor Stokis 1 (Unit Kemitraan)', '[cek] Vendor Stokis 2', '[cek] Kelompok', '[cek] NIM', '[cek] Jml pesanan APA SAJA (kecuali batal)', '[cek] Tgl pesanan terakhir APA SAJA', '[cek] Vendor (apa saja)', '[cek] Status (apa saja)', '[cek] Kode SKU (apa saja)', '[cek] Pesanan lewat unit sesama mitra', '[cek] Stokis lewat unit sesama mitra', 'Catatan'];

        [$sheet, $keluar] = $this->kelompokSouvenir($semua);

        $susun = function (array $daftar, string $grup) use ($kolom) {
            $isi = [$kolom];
            foreach ($daftar as $i => [$r, $punya, $vend]) {
                $u = $r['u'] ?? [];
                $sh = $r['shop'] ?? [];
                $isi[] = [
                    $i + 1, $u['id_record'] ?? '', (string) $r['no_cab'], $r['nama'], $u['jenis'] ?? '', $u['ops'] ?? '',
                    $sh['id'] ?? '', $sh['first'] ?? '', $sh['last'] ?? '', $sh['roles'] ?? $r['role_shop'],
                    $u['telp'] ?? '', $u['alamat'] ?? '', $u['rt'] ?? '', $u['rw'] ?? '', $u['prov'] ?? '', $u['kab'] ?? '', $u['kec'] ?? '', $u['kel'] ?? '', $u['pos'] ?? '',
                    '', 2,
                    $grup === 'tidak' ? '' : ($grup === 'jakarta' ? 'Stokis Jakarta' : (self::namaStokis($vend) ?: $r['vs1'])),
                    false,
                    $vend, $r['tgl'] ?? '', (string) ($r['order_id'] ?? ''), $r['vs1'] ?? '', $r['vs2'] ?? '', $r['kelompok'] ?? '', $r['nim'] ?? '',
                    $r['v']['apa']['jml'] ?? '', $r['v']['apa']['tgl'] ?? '', $r['v']['apa']['vendor'] ?? '', $r['v']['apa']['status'] ?? '', $r['v']['apa']['rumah'] ?? '',
                    $r['via'] ?? '', $r['stokis_via'] ?? '',
                    $grup === 'tidak' ? (! empty($r['tanpa_lama']) && ($r['tgl'] ?? '') !== '' ? 'Tidak ada orderan dalam batas bulan (pesanan terakhir ' . $r['tgl'] . ')' : 'Tidak ada orderan') : '',
                ];
            }
            return $isi;
        };

        $sheets = [
            'Stokis Akt, PUA, Stokis Psf.' => $susun($sheet['stokis'], 'stokis'),
            'Tidak Ada Order'              => $susun($sheet['tidak'], 'tidak'),
            'Stokis Jakarta'               => $susun($sheet['jakarta'], 'jakarta'),
            'Dikeluarkan (cek)'            => $keluar,
        ];
        if (count($keluar) <= 1) {
            unset($sheets['Dikeluarkan (cek)']); // tidak ada yang dikeluarkan: cukup 3 sheet seperti contoh Excel
        }

        $export = new class($sheets) implements \Maatwebsite\Excel\Concerns\WithMultipleSheets {
            public function __construct(private array $s) {}
            public function sheets(): array
            {
                $out = [];
                foreach ($this->s as $judul => $data) {
                    $out[] = new class($judul, $data) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithTitle, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\ShouldAutoSize {
                        public function __construct(private string $j, private array $d) {}
                        public function array(): array { return $this->d; }
                        public function title(): string { return mb_substr($this->j, 0, 31); }
                        public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet) { return [1 => ['font' => ['bold' => true]]]; }
                    };
                }
                return $out;
            }
        };

        return \Maatwebsite\Excel\Facades\Excel::download($export, 'souvenir-kld27-' . date('Ymd') . '.xlsx');
    }

    public function index(Request $request)
    {
        $cache = $this->dataRekap($request->boolean('segarkan'));
        $semua = $cache['data'];
        $waktuData = $cache['waktu'];
        $diag = $cache['diag'] ?? [];

        $q        = trim((string) $request->input('q'));
        $fCab     = trim((string) $request->input('cab'));
        $fNim     = trim((string) $request->input('nim'));
        $fIdPesan = trim((string) $request->input('id_pesan'));
        $fRumah   = strtoupper(trim((string) $request->input('rumah')));
        $fRole    = trim((string) $request->input('role'));
        $fDari    = trim((string) $request->input('tgl_dari'));
        $fSampai  = trim((string) $request->input('tgl_sampai'));
        $fMin     = (int) $request->input('min_pesanan');
        $fStokis  = strtoupper(trim((string) $request->input('stokis')));
        $fJenis   = trim((string) $request->input('jenis'));  // filter Jenis Unit ('-' = kosong)
        $vendor   = trim((string) $request->input('vendor'));
        $kelompok = strtoupper((string) $request->input('kelompok', 'YPAI')); // YPAI (default), PUA, SEMUA
        if ($kelompok === 'PUW1') {
            $kelompok = 'PUA';
        }
        $bulan    = max(1, min(24, (int) ($request->input('bulan') ?: 3)));
        $souv     = (string) $request->input('souvenir', 'dasar');  // dasar (default: semua unit tanpa role ua_block), layak, semua, blok, lama, belum
        $batas    = Carbon::now()->subMonths($bulan)->startOfMonth()->format('Y-m-d'); // mulai tanggal 1 bulan tsb (mis. 12 Des - 3 bln = 1 Sep)
        $mode     = in_array($request->input('pesanan'), ['semua', 'bayar', 'jkt'], true) ? $request->input('pesanan') : 'bayar';

        $semua = $this->hitungKelompokSouvenir($semua, $mode, $batas);

        $opsi = ['nama' => [], 'cab' => [], 'nim' => [], 'id' => [], 'role' => []];
        foreach ($semua as $r) {
            $opsi['nama'][$r['nama']] = true;
            $opsi['cab'][$r['no_cab']] = true;
            if ($r['nim'] !== '') {
                $opsi['nim'][$r['nim']] = true;
            }
            if ($r['order_id'] !== '') {
                $opsi['id'][(string) $r['order_id']] = true;
            }
            foreach (array_filter(array_map('trim', explode(',', (string) $r['role_shop']))) as $rl) {
                $opsi['role'][$rl] = true;
            }
        }
        foreach ($opsi as $k => $v) {
            $kunciOpsi = array_map('strval', array_keys($v));
            natcasesort($kunciOpsi);
            $opsi[$k] = array_values($kunciOpsi);
        }

        $daftarRumah = collect($semua)->pluck('rumah')->flatMap(fn ($x) => array_filter(array_map('trim', explode(',', (string) $x))))->unique()->sort()->values()->all();
        $daftarVendor = collect($semua)->pluck('vendor')->filter()->unique()->sort()->values()->all();

        $baris = array_values(array_filter($semua, function ($r) use ($q, $vendor, $kelompok, $souv, $fStokis, $fJenis, $fCab, $fNim, $fIdPesan, $fRumah, $fRole, $fDari, $fSampai, $fMin) {
            if ($q !== '' && $r['nama'] !== $q) {
                return false;
            }
            if ($fCab !== '' && (string) $r['no_cab'] !== $fCab) {
                return false;
            }
            if ($fStokis !== '' && ! in_array($fStokis, $r['stokis_kode'], true)) {
                return false;
            }
            if ($fJenis !== '' && (trim((string) ($r['u']['jenis'] ?? '')) ?: '-') !== $fJenis) {
                return false;
            }
            if ($fNim !== '' && $r['nim'] !== $fNim) {
                return false;
            }
            if ($fIdPesan !== '' && (string) $r['order_id'] !== $fIdPesan) {
                return false;
            }
            if ($fRumah !== '' && ! in_array($fRumah, array_map('trim', explode(',', strtoupper((string) $r['rumah']))), true)) {
                return false;
            }
            if ($fRole !== '' && ! in_array($fRole, array_map('trim', explode(',', (string) $r['role_shop'])), true)) {
                return false;
            }
            if ($fDari !== '' && ($r['tgl'] === null || $r['tgl'] < $fDari)) {
                return false;
            }
            if ($fSampai !== '' && ($r['tgl'] === null || $r['tgl'] > $fSampai)) {
                return false;
            }
            if ($fMin > 0 && $r['jml'] < $fMin) {
                return false;
            }
            if ($vendor !== '' && $r['vendor'] !== $vendor) {
                return false;
            }
            if ($kelompok !== '' && $kelompok !== 'SEMUA' && $r['kelompok'] !== $kelompok) {
                return false;
            }
            if (in_array($souv, ['stokis', 'jakarta', 'tanpa', 'terlewat'], true)) {
                if (! empty($r['ua_block']) || empty($r['akun_aktif']) || $r['grup'] !== $souv) {
                    return false;
                }
            } elseif ($souv === 'dasar') {
                if (! empty($r['ua_block']) || empty($r['akun_aktif']) || ($r['grup'] ?? '') === 'terlewat') {
                    return false;
                }
            } elseif ($souv !== 'semua' && $souv !== '' && $r['souv'] !== $souv) {
                return false;
            }

            return true;
        }));

        $judulKolom = ['No', 'Nama Unit', 'No Cab', 'NIM (No Induk Mitra)', 'Kelompok', 'Jenis Unit', 'Pesanan Terakhir', 'ID Pesan', 'Vendor/Stokis (Shop)', 'Kode SKU', 'Role di Shop', 'Status Souvenir', 'Alasan BLOK', 'Total Pesanan', 'Hari Sejak Pesan'];
        $baruBaris = function (int $i, array $r) {
            return [$i + 1, $r['nama'], (string) $r['no_cab'], $r['nim'], $r['kelompok'], $r['u']['jenis'] ?? '', $r['tgl'] ?? '', (string) $r['order_id'], $r['vendor'], $r['rumah'], $r['role_shop'], self::LABEL_SOUVENIR[$r['souv']] ?? '', $r['alasan_blok'], $r['jml'], $r['hari'] ?? ''];
        };

        if ($request->boolean('unduh')) {
            return response()->streamDownload(function () use ($baris, $judulKolom, $baruBaris) {
                $f = fopen('php://output', 'w');
                fwrite($f, "\xEF\xBB\xBF");
                fputcsv($f, $judulKolom, ';');
                foreach ($baris as $i => $r) {
                    fputcsv($f, $baruBaris($i, $r), ';');
                }
                fclose($f);
            }, 'rekap-unit-souvenir-' . date('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        // ===== Export format souvenir (3 sheet, mengikuti contoh Excel: Stokis / Tidak Ada Order / Stokis Jakarta) =====
        if ($request->boolean('xlsx_souvenir')) {
            $untukExport = $kelompok === 'SEMUA' ? $semua : array_values(array_filter($semua, fn ($r) => $r['kelompok'] === $kelompok));

            return $this->exportSouvenir($untukExport, $batas);
        }

        // Export Excel utama = format 3 sheet seperti contoh Excel (Stokis / Tidak Ada Order / Stokis Jakarta), mengikuti filter yang sedang tampil.
        // Format datar 1 sheet lama masih bisa dipanggil dengan ?xlsx_datar=1
        if ($request->boolean('xlsx') && ! $request->boolean('xlsx_datar')) {
            return $this->exportSouvenir($baris, $batas);
        }

        if ($request->boolean('xlsx') || $request->boolean('xlsx_datar')) {
            $isi = [$judulKolom];
            foreach ($baris as $i => $r) {
                $isi[] = $baruBaris($i, $r);
            }
            $export = new class($isi) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\ShouldAutoSize, \Maatwebsite\Excel\Concerns\WithColumnFormatting {
                public function __construct(private array $d) {}
                public function array(): array { return $this->d; }
                public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet) { return [1 => ['font' => ['bold' => true]]]; }
                public function columnFormats(): array { return ['C' => \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT, 'F' => \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT]; }
            };

            return \Maatwebsite\Excel\Facades\Excel::download($export, 'rekap-unit-souvenir-' . date('Ymd') . '.xlsx');
        }

        if ($request->boolean('cetak')) {
            $judulFilter = array_filter([
                'Kelompok: ' . ($kelompok === 'SEMUA' || $kelompok === '' ? 'YPAI + PUA' : $kelompok),
                $souv !== 'semua' && $souv !== '' ? 'Status: ' . (self::LABEL_SOUVENIR[$souv] ?? $souv) : null,
                'Pesanan: ' . ['bayar' => 'sudah dibayar (diproses/selesai), tanpa DLC/EBT/LG', 'jkt' => 'sudah dibayar, kode SKU JKT', 'semua' => 'semua (kecuali batal)'][$mode] . ' | terakhir dalam ' . $bulan . ' bulan (sejak ' . date('d/m/Y', strtotime($batas)) . ')',
                $q !== '' ? 'Nama: ' . $q : null,
                $fCab !== '' ? 'No Cab: ' . $fCab : null,
                $fNim !== '' ? 'NIM: ' . $fNim : null,
                $fIdPesan !== '' ? 'ID Pesan: ' . $fIdPesan : null,
                $fRumah !== '' ? 'Kode SKU: ' . $fRumah : null,
                $fRole !== '' ? 'Role: ' . $fRole : null,
                $fDari !== '' ? 'Pesanan dari ' . $fDari : null,
                $fSampai !== '' ? 'Pesanan sampai ' . $fSampai : null,
                $fMin > 0 ? 'Total pesanan >= ' . $fMin : null,
                $vendor !== '' ? 'Vendor: ' . $vendor : null,
            ]);

            return view('ordermanual::order-manual.modul.rekap-unit-aktif-pdf', [
                'baris' => $baris,
                'filter' => implode(' | ', $judulFilter),
                'tanggal' => $waktuData,
            ]);
        }

        $ringkas = ['total' => 0, 'dasar' => 0, 'uablock' => 0, 'tanpaua' => 0, 'terlewat' => 0, 'layak' => 0, 'blok' => 0, 'noakun' => 0, 'lama' => 0, 'belum' => 0];
        $ringkas['total'] = 0;
        foreach ($semua as $r) {
            if ($kelompok !== '' && $kelompok !== 'SEMUA' && $r['kelompok'] !== $kelompok) {
                continue;
            }
            $ringkas['total']++;
            $ringkas[$r['souv']]++;
            if (! empty($r['ua_block'])) {
                $ringkas['uablock']++;
            } elseif (empty($r['akun_aktif'])) {
                $ringkas['tanpaua']++;
            } elseif (($r['grup'] ?? '') === 'terlewat') {
                $ringkas['terlewat']++;
            } else {
                $ringkas['dasar']++;
            }
        }

        // Pecahan daftar dasar per Jenis Unit: total unit = dasar + role ua_block
        $pecah = [];
        $pecahGrup = ['stokis' => 0, 'jakarta' => 0, 'tanpa' => 0, 'terlewat' => 0];
        foreach ($semua as $r) {
            if (($kelompok === '' || $kelompok === 'SEMUA' || $r['kelompok'] === $kelompok) && empty($r['ua_block']) && ! empty($r['akun_aktif'])) {
                $pecahGrup[$r['grup']]++;
            }
            if ($kelompok !== '' && $kelompok !== 'SEMUA' && $r['kelompok'] !== $kelompok) {
                continue;
            }
            $jn = trim((string) ($r['u']['jenis'] ?? '')) ?: '-';
            $pecah[$jn] ??= ['total' => 0, 'dasar' => 0, 'uablock' => 0, 'noakun' => 0, 'terlewat' => 0];
            $pecah[$jn]['total']++;
            if (! empty($r['ua_block'])) {
                $pecah[$jn]['uablock']++;
            } elseif (empty($r['akun_aktif'])) {
                $pecah[$jn]['noakun']++;
            } elseif (($r['grup'] ?? '') === 'terlewat') {
                $pecah[$jn]['terlewat']++;
            } else {
                $pecah[$jn]['dasar']++;
            }
        }
        ksort($pecah);

        // Unit mana saja yang order ke tiap stokis (hanya daftar dasar)
        $perStokis = [];
        foreach (self::DAFTAR_STOKIS as $kode => [$nm, $st]) {
            $perStokis[$kode] = ['nama' => $nm, 'status' => $st, 'unit' => 0];
        }
        foreach ($semua as $r) {
            if (($kelompok !== '' && $kelompok !== 'SEMUA' && $r['kelompok'] !== $kelompok) || ! empty($r['ua_block']) || empty($r['akun_aktif'])) {
                continue;
            }
            foreach ($r['stokis_kode'] as $kd) {
                $perStokis[$kd]['unit']++;
            }
        }

        return view('ordermanual::order-manual.modul.rekap-unit-aktif', compact('perStokis', 'fStokis', 'pecah', 'pecahGrup', 'fJenis', 'baris', 'ringkas', 'daftarVendor', 'q', 'vendor', 'kelompok', 'bulan', 'souv', 'waktuData', 'diag', 'mode', 'daftarRumah', 'opsi', 'fCab', 'fNim', 'fIdPesan', 'fRumah', 'fRole', 'fDari', 'fSampai', 'fMin'));
    }
}
