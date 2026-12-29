<?php

namespace App\Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Import\Services\PerbaruiStatusHeader;
use App\Modules\Import\Support\StatusSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Persetujuan admin untuk status sync.
 *
 * Order biMBA Shop yang masih on-hold tetapi dibayar di luar Kasdana (wallet / cod / other = LICENSI / bacs) tidak punya
 * bukti bayar di Kasdana, jadi status sync-nya "menunggu admin". Admin menaikkannya menjadi "proses" di sini.
 * Yang diubah HANYA status sync (dengan catatan siapa dan kapan). Status biMBA Shop dan status Kasdana tidak disentuh.
 *
 * Route diberi middleware 'admin'; pemeriksaan di sini hanya lapis kedua.
 */
class StatusSyncController extends Controller
{
    public function proses(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');

        if (! Schema::hasTable('status_sync_persetujuan')) {
            return response()->json(['ok' => false, 'message' => 'Tabel persetujuan belum ada: jalankan php artisan migrate.'], 500);
        }

        $data = $request->validate([
            'ids'     => 'required|array|min:1|max:500',
            'ids.*'   => 'required|string|max:100',
            'catatan' => 'nullable|string|max:200',
            'tujuan'   => 'nullable|array',
            'tujuan.*' => 'in:proses,selesai,batal',
        ]);
        $ids = array_values(array_unique(array_map('trim', $data['ids'])));
        [$boleh, $ditolak] = $this->saring($ids);
        $this->simpanPersetujuan($boleh, $data['tujuan'] ?? [], $data['catatan'] ?? null, $request->user());

        return response()->json(['ok' => true, 'diproses' => count($boleh), 'ditolak' => $ditolak]);
    }

    /**
     * Persetujuan MASSAL (admin): semua order "menunggu admin" pada rentang tanggal pesan, termasuk order Stokis Pasif
     * Sragen (SGN) yang tidak punya tabel header. Dikerjakan bertahap; JS memanggil ulang sampai sisa = 0.
     */
    public function prosesSemua(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');

        if (! Schema::hasTable('status_sync_persetujuan')) {
            return response()->json(['ok' => false, 'message' => 'Tabel persetujuan belum ada: jalankan php artisan migrate.'], 500);
        }

        $data = $request->validate([
            'dari'    => 'required|date',
            'sampai'  => 'required|date|after_or_equal:dari',
            'catatan' => 'nullable|string|max:200',
            'sgn'     => 'nullable|boolean',
            'tujuan'  => 'nullable|in:proses,selesai,batal',
        ]);
        $tujuan = $data['tujuan'] ?? 'proses';
        $punyaTujuan = Schema::hasColumn('status_sync_persetujuan', 'status_tujuan');
        $dari = substr($data['dari'], 0, 10);
        $sampai = substr($data['sampai'], 0, 10);

        $kandidat = [];
        foreach (PerbaruiStatusHeader::TABEL as $tb) {
            if (! Schema::hasTable($tb) || ! Schema::hasColumn($tb, 'status_sync')) {
                continue;
            }
            foreach (DB::table($tb)->where('status_sync', StatusSync::MENUNGGU_ADMIN)->whereNotNull('id_pesan')
                ->whereBetween('tgl_pesan', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])->pluck('id_pesan') as $id) {
                $kandidat[(string) $id] = true;
            }
        }

        if (! empty($data['sgn'])) {
            $header = [];
            foreach (PerbaruiStatusHeader::TABEL as $tb) {
                if (Schema::hasTable($tb) && Schema::hasColumn($tb, 'id_pesan')) {
                    foreach (DB::table($tb)->whereNotNull('id_pesan')->pluck('id_pesan') as $h) {
                        $header[(string) $h] = true;
                    }
                }
            }
            $sgn = DB::table('bimbashop_orders')->where('item_sku', 'like', '%-SGN%')
                ->whereBetween('order_date', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
                ->orderBy('id')->get(['order_id', 'status', 'payment_method']);
            $lihat = [];
            foreach ($sgn as $b) {
                $id = (string) $b->order_id;
                if (isset($lihat[$id]) || isset($header[$id])) {
                    continue;
                }
                $lihat[$id] = true; // baris pertama order, sama dengan dataShop()
                if (in_array(StatusSync::normStatus($b->status), StatusSync::SHOP_TAHAN, true)
                    && in_array(StatusSync::normMetode($b->payment_method), StatusSync::METODE_ADMIN, true)) {
                    $kandidat[$id] = true;
                }
            }
        }

        $ids = array_map('strval', array_keys($kandidat));
        $sudah = [];
        foreach (array_chunk($ids, 1000) as $potong) {
            foreach (DB::table('status_sync_persetujuan')->whereIn('order_id', $potong)->pluck('order_id') as $o) {
                $sudah[(string) $o] = true;
            }
        }
        $ids = array_values(array_filter($ids, fn ($i) => ! isset($sudah[$i])));

        $batch = array_slice($ids, 0, 1500);
        $shop = $this->dataShop($batch);
        $lunas = $this->kasdanaLunas($batch);
        $boleh = array_values(array_filter($batch, fn ($i) => isset($shop[$i])
            && StatusSync::bisaDisetujuiAdmin($shop[$i]['status'], $shop[$i]['metode'], isset($lunas[$i]))));

        $user = $request->user();
        $catatan = $data['catatan'] ?? 'Persetujuan massal ' . $dari . ' s/d ' . $sampai;
        foreach (array_chunk($boleh, 500) as $potong) {
            $baris = [];
            foreach ($potong as $id) {
                $baris[] = ['order_id' => $id, 'oleh_id' => $user->id, 'oleh_nama' => $user->name,
                    'catatan' => $catatan, 'created_at' => now(), 'updated_at' => now()]
                    + ($punyaTujuan ? ['status_tujuan' => $tujuan] : [])
                    + (Schema::hasColumn('status_sync_persetujuan', 'disetujui_pada') ? ['disetujui_pada' => now(), 'disetujui_oleh' => $user->name] : []);
            }
            DB::table('status_sync_persetujuan')->insertOrIgnore($baris);
            app(PerbaruiStatusHeader::class)->hitungUlangOrder($potong);
        }

        // bila tidak ada satu pun yang lolos, hentikan pengulangan (sisa dianggap tidak layak disetujui)
        $sisa = $boleh ? max(0, count($ids) - count($batch)) : 0;

        return response()->json(['ok' => true, 'diproses' => count($boleh), 'sisa' => $sisa]);
    }

    /**
     * Daftar order satu bulan (tanggal pesan) untuk popup tinjauan admin: status Shop, metode, Kasdana, status sync.
     * Termasuk order Stokis Pasif Sragen (SGN) yang tidak punya tabel header. Hanya membaca, tidak mengubah apa pun.
     */
    public function daftar(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');

        $h = $this->ambilDaftar($request);

        return response()->json(['ok' => true, 'total' => $h['total'], 'ringkas' => $h['ringkas'], 'baris' => array_slice($h['baris'], 0, 3000)]);
    }

    /** Isi daftar (dipakai popup dan export): semua baris, tanpa batas tampil. */
    private function ambilDaftar(Request $request): array
    {

        $data = $request->validate([
            'bulan'  => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'dari'   => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
            'sgn'    => 'nullable|boolean',
            'tampil' => 'nullable|in:menunggu_admin,tidak_dihitung,semua,diubah_admin',
            'halaman' => 'nullable|in:jakarta,logistik',
            'sumber'  => 'nullable|string|max:20',
        ]);
        // halaman yang tidak mengirim parameter (tab lama yang belum dimuat ulang) dikenali dari alamat asalnya
        $halaman = $data['halaman'] ?? (str_contains((string) $request->headers->get('referer'), '/penjualan/logistik') ? 'logistik' : 'jakarta');
        $data['halaman'] = $halaman;
        $tabelHalaman = $halaman === 'logistik'
            ? ['logistik_aktif', 'logistik_pasif']
            : ['jakarta_aktif', 'jakarta_pasif', 'jakarta_dlc', 'jakarta_ebt', 'jakarta_inv', 'jakarta_bss'];
        abort_unless(! empty($data['bulan']) || (! empty($data['dari']) && ! empty($data['sampai'])), 422, 'Isi bulan atau rentang tanggal.');
        $pakaiSgn = ($data['halaman'] ?? 'jakarta') !== 'logistik' && (! array_key_exists('sgn', $data) || (bool) $data['sgn']);
        $tampil = $data['tampil'] ?? 'menunggu_admin';
        if (! empty($data['dari']) && ! empty($data['sampai'])) {
            $awal = substr($data['dari'], 0, 10) . ' 00:00:00';
            $akhir = substr($data['sampai'], 0, 10) . ' 23:59:59';
        } else {
            $awal = $data['bulan'] . '-01 00:00:00';
            $akhir = date('Y-m-t', strtotime($data['bulan'] . '-01')) . ' 23:59:59';
        }

        $label = ['jakarta_aktif' => 'JKT', 'jakarta_pasif' => 'JKTP', 'jakarta_dlc' => 'DLC', 'jakarta_ebt' => 'EBT',
            'jakarta_inv' => 'INV', 'jakarta_bss' => 'BSS', 'logistik_aktif' => 'LG Aktif', 'logistik_pasif' => 'LG Pasif'];

        $baris = [];
        $header = [];
        foreach (PerbaruiStatusHeader::TABEL as $tb) {
            if (! Schema::hasTable($tb) || ! Schema::hasColumn($tb, 'status_sync')) {
                continue;
            }
            // jakarta_pasif memuat JKTP dan order lama DLC/EBT/INV/BSS: rumah sebenarnya ada di kolom jenis
            $pakaiJenis = $tb === 'jakarta_pasif' && Schema::hasColumn($tb, 'jenis');
            $kolom = ['id_pesan', 'tgl_pesan', 'status_shop', 'status_kasdana', 'status_sync'];
            if ($pakaiJenis) {
                $kolom[] = 'jenis';
            }
            foreach (DB::table($tb)->whereNotNull('id_pesan')->get($kolom) as $h) {
                $id = (string) $h->id_pesan;
                $header[$id] = true;
                if (! in_array($tb, $tabelHalaman, true) || $h->tgl_pesan < $awal || $h->tgl_pesan > $akhir || isset($baris[$id])) {
                    continue;
                }
                $baris[$id] = ['id' => $id, 'tgl' => substr((string) $h->tgl_pesan, 0, 10), 'sumber' => ($pakaiJenis && in_array(strtoupper(trim((string) ($h->jenis ?? ''))), ['JKTP', 'DLC', 'EBT', 'INV', 'BSS'], true))
                        ? strtoupper(trim((string) $h->jenis)) : ($label[$tb] ?? $tb),
                    'shop' => (string) $h->status_shop, 'kasdana' => (string) $h->status_kasdana, 'sync' => (string) $h->status_sync];
            }
        }

        $sgn = $pakaiSgn
            ? DB::table('bimbashop_orders')->where('item_sku', 'like', '%-SGN%')
                ->whereBetween('order_date', [$awal, $akhir])->orderBy('id')->get(['order_id', 'status', 'order_date'])
            : collect();
        $sgnIds = [];
        foreach ($sgn as $b) {
            $id = (string) $b->order_id;
            if (! isset($header[$id]) && ! isset($baris[$id]) && ! isset($sgnIds[$id])) {
                $sgnIds[$id] = substr((string) $b->order_date, 0, 10);
            }
        }

        $semuaIds = array_map('strval', array_merge(array_keys($baris), array_keys($sgnIds)));
        $shop = $this->dataShop($semuaIds);
        $lunas = $this->kasdanaLunas(array_map('strval', array_keys($sgnIds)));
        $setuju = [];
        $detail = [];
        foreach (array_chunk($semuaIds, 1000) as $potong) {
            foreach (DB::table('status_sync_persetujuan')->whereIn('order_id', $potong)->get() as $o) {
                $oid = (string) $o->order_id;
                $setuju[$oid] = in_array($o->status_tujuan ?? 'proses', ['selesai', 'batal'], true) ? $o->status_tujuan : 'proses';
                $detail[$oid] = ['oleh' => (string) $o->oleh_nama, 'waktu' => substr((string) $o->updated_at, 0, 16)];
            }
        }
        foreach ($sgnIds as $id => $tgl) {
            $st = $shop[$id]['status'] ?? null;
            $baris[$id] = ['id' => $id, 'tgl' => $tgl, 'sumber' => 'SGN', 'shop' => (string) $st,
                'kasdana' => isset($lunas[$id]) ? 'SUCCESS' : '',
                'sync' => StatusSync::hitung($st, $shop[$id]['metode'] ?? null, isset($lunas[$id]), $setuju[$id] ?? false)];
        }

        $ringkas = [];
        $hasil = [];
        foreach ($baris as $id => $r) {
            $r['id'] = (string) $id;
            $r['metode'] = (string) ($shop[$id]['metode'] ?? '');
            $r['nama'] = (string) ($shop[$id]['nama'] ?? '');
            $r['disetujui'] = isset($setuju[$id]);
            $r['tujuan'] = $setuju[$id] ?? '';
            $r['oleh'] = $detail[$id]['oleh'] ?? '';
            $r['waktu'] = $detail[$id]['waktu'] ?? '';
            // yang sudah diubah admin tetap bisa dicentang (untuk mengubah lagi atau membatalkan persetujuan)
            $r['bisa'] = $r['sync'] === StatusSync::MENUNGGU_ADMIN || ($tampil === 'diubah_admin' && $r['disetujui']);
            if ($r['disetujui']) {
                $ringkas['diubah_admin'] = ($ringkas['diubah_admin'] ?? 0) + 1;
            }
            $ringkas[$r['sync'] ?: 'belum_dihitung'] = ($ringkas[$r['sync'] ?: 'belum_dihitung'] ?? 0) + 1;
            // filter Sumber (JKT, JKTP, DLC, ... SGN); ringkasan di atas tetap menghitung semua sumber
            if (! empty($data['sumber']) && $r['sumber'] !== $data['sumber']) {
                continue;
            }
            $ok = $tampil === 'semua'
                || ($tampil === 'menunggu_admin' && $r['bisa'])
                || ($tampil === 'diubah_admin' && $r['disetujui'])
                || ($tampil === 'tidak_dihitung' && ! in_array($r['sync'], StatusSync::DIHITUNG, true));
            if ($ok) {
                $hasil[] = $r;
            }
        }
        usort($hasil, fn ($a, $b) => [$a['tgl'], $a['id']] <=> [$b['tgl'], $b['id']]);
        $total = count($hasil);

        return ['total' => $total, 'ringkas' => $ringkas, 'baris' => $hasil];
    }

    /** Export Excel isi popup (filter yang sama), lengkap dengan kolom "Status Sync Baru" untuk diisi lalu diimport kembali. */
    public function export(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');

        try {
            $h = $this->ambilDaftar($request);
            $baris = $h['baris'];
            if ($request->filled('status_shop')) {
                $baris = array_values(array_filter($baris, fn ($r) => $r['shop'] === $request->status_shop));
            }

            $logistik = $request->get('halaman') === 'logistik';
            $rows = [];
            foreach ($baris as $r) {
                $rows[] = array_values(array_filter([
                    $r['id'], $r['tgl'], $r['sumber'], $logistik ? $r['nama'] : false, $r['shop'], $r['metode'], $r['kasdana'],
                    StatusSync::label($r['sync']),
                    '',
                    ($r['sync'] === StatusSync::MENUNGGU_ADMIN || $r['disetujui']) ? 'Ya' : 'Tidak',
                    $r['oleh'], $r['waktu'],
                ], fn ($v) => $v !== false));
            }

            $halaman = $request->get('halaman') === 'logistik' ? 'Logistik' : 'Jakarta';
            $rentang = $request->filled('dari') ? $request->dari . '_sd_' . $request->sampai : ($request->bulan ?? 'semua');

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Modules\Order\Exports\StatusSyncExport($rows, $logistik), "Status-Sync-{$halaman}-{$rentang}.xlsx");
        } catch (\Throwable $e) {
            report($e);

            return response('Export gagal: ' . $e->getMessage() . ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']', 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
    }

    /**
     * Import Excel hasil export: kolom "Status Sync Baru" berisi Processing / Completed / Cancelled
     * (atau "Menunggu admin" untuk mengembalikan perubahan admin). Baris kosong dilewati.
     * Perubahan langsung berlaku, sama seperti mengubah dari popup.
     */
    public function import(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');
        @set_time_limit(300);
        @ini_set('memory_limit', '768M');

        if (! Schema::hasTable('status_sync_persetujuan')) {
            return response()->json(['ok' => false, 'message' => 'Tabel persetujuan belum ada: jalankan php artisan migrate.'], 500);
        }

        $request->validate([
            'file'    => 'required|file|mimes:xlsx,xls,csv|max:20480',
            'catatan' => 'nullable|string|max:200',
        ]);

        $norm = fn ($v) => preg_replace('/[^a-z0-9]/', '', strtolower((string) $v));
        $sheet = \Maatwebsite\Excel\Facades\Excel::toArray(new class {}, $request->file('file'))[0] ?? [];

        $kolId = $kolBaru = $kolSekarang = $barisHeader = null;
        foreach (array_slice($sheet, 0, 5, true) as $i => $r) {
            foreach ($r as $c => $v) {
                $n = $norm($v);
                if ($n === 'orderid') { $kolId = $c; }
                if (str_starts_with($n, 'statussyncbaru')) { $kolBaru = $c; }
                if (str_starts_with($n, 'statussyncsekarang')) { $kolSekarang = $c; }
            }
            if ($kolId !== null && $kolBaru !== null) { $barisHeader = $i; break; }
            $kolId = $kolBaru = null;
        }
        if ($barisHeader === null) {
            return response()->json(['ok' => false, 'message' => 'Kolom "Order ID" dan "Status Sync Baru" tidak ditemukan. Pakai file hasil Export dan isi kolom Status Sync Baru.'], 422);
        }

        $peta = ['processing' => 'proses', 'proses' => 'proses', 'completed' => 'selesai', 'selesai' => 'selesai',
            'cancelled' => 'batal', 'canceled' => 'batal', 'batal' => 'batal',
            'menungguadmin' => 'kembali', 'kembalikan' => 'kembali'];

        $ubah = [];
        $kembali = [];
        $lewat = [];
        $terbaca = $terisi = 0;
        $dariSekarang = [];
        $contohIsi = [];
        foreach ($sheet as $i => $r) {
            if ($i <= $barisHeader) { continue; }
            $terbaca++;
            $baru = trim((string) ($r[$kolBaru] ?? ''));
            $pakaiSekarang = false;
            if ($baru === '' && $kolSekarang !== null) {
                // admin menimpa kolom "Status Sync Sekarang": dibaca hanya bila isinya status tujuan (bukan Menunggu admin)
                $sek = trim((string) ($r[$kolSekarang] ?? ''));
                if (in_array($norm($sek), ['processing', 'proses', 'completed', 'selesai', 'cancelled', 'canceled', 'batal'], true)) {
                    $baru = $sek;
                    $pakaiSekarang = true;
                }
            }
            if ($baru !== '') { $terisi++; if (count($contohIsi) < 3) { $contohIsi[] = $baru; } }
            if ($baru === '') { continue; }
            $id = $r[$kolId] ?? '';
            if (is_float($id) && floor($id) == $id) { $id = (int) $id; }
            $id = trim((string) $id);
            if ($id === '') { continue; }
            $tujuan = $peta[$norm($baru)] ?? null;
            if ($tujuan === null) {
                $lewat[] = "baris " . ($i + 1) . " ({$id}): status \"{$baru}\" tidak dikenal (pakai Processing / Completed / Cancelled / Menunggu admin)";
                continue;
            }
            if ($pakaiSekarang) { $dariSekarang[$id] = true; }
            unset($ubah[$id]);
            $kembali = array_values(array_diff($kembali, [$id]));
            $tujuan === 'kembali' ? $kembali[] = $id : $ubah[$id] = $tujuan;
        }

        $user = $request->user();
        $catatan = $request->input('catatan') ?: 'Import Excel ' . now()->format('d/m/Y H:i');
        $diubah = 0;
        $abaikan = 0;
        foreach (array_chunk(array_keys($ubah), 500) as $potong) {
            $potong = array_map('strval', $potong);
            [$boleh, $ditolak] = $this->saring($potong);
            foreach ($ditolak as $t) {
                $idT = strstr($t, ':', true);
                // baris dari kolom Sekarang yang ditolak = status asli dari Shop/Kasdana (bukan perubahan admin): diabaikan diam-diam
                if (isset($dariSekarang[$idT])) { $abaikan++; continue; }
                $lewat[] = $t;
            }
            $this->simpanPersetujuan($boleh, $ubah, $catatan, $user);
            $diubah += count($boleh);
        }

        $dikembalikan = 0;
        foreach (array_chunk($kembali, 500) as $potong) {
            $dikembalikan += DB::table('status_sync_persetujuan')->whereIn('order_id', $potong)->delete();
            app(PerbaruiStatusHeader::class)->hitungUlangOrder($potong);
        }

        return response()->json([
            'ok' => true, 'diubah' => $diubah, 'dikembalikan' => $dikembalikan,
            'dilewati' => count($lewat), 'contoh' => array_slice($lewat, 0, 25),
            'terbaca' => $terbaca, 'terisi' => $terisi, 'abaikan' => $abaikan,
            'judul' => trim((string) ($sheet[$barisHeader][$kolBaru] ?? '')),
            'contohIsi' => $contohIsi,
        ]);
    }

    /** Pisahkan order yang boleh diubah admin dari yang ditolak (beserta alasannya). @return array{0:array,1:array} */
    private function saring(array $ids): array
    {
        $shop = $this->dataShop($ids);
        $lunas = $this->kasdanaLunas($ids);
        $boleh = [];
        $ditolak = [];
        foreach ($ids as $id) {
            if (! isset($shop[$id])) {
                $ditolak[] = "{$id}: tidak ada di data biMBA Shop";
                continue;
            }
            if (! StatusSync::bisaDisetujuiAdmin($shop[$id]['status'], $shop[$id]['metode'], isset($lunas[$id]))) {
                $ditolak[] = "{$id}: bukan on-hold yang dibayar wallet/cod/LICENSI, atau sudah dibayar di Kasdana";
                continue;
            }
            $boleh[] = $id;
        }

        return [$boleh, $ditolak];
    }

    /** Simpan perubahan admin (langsung berlaku) lalu hitung ulang status sync order tersebut. */
    private function simpanPersetujuan(array $boleh, array $tujuanMap, ?string $catatan, $user): void
    {
        $punyaSetuju = Schema::hasColumn('status_sync_persetujuan', 'disetujui_pada');
        $punyaTujuan = Schema::hasColumn('status_sync_persetujuan', 'status_tujuan');

        foreach ($boleh as $id) {
            $ada = DB::table('status_sync_persetujuan')->where('order_id', $id)->exists();
            $nilai = [
                'oleh_id'    => $user->id,
                'oleh_nama'  => $user->name,
                'catatan'    => $catatan,
                'updated_at' => now(),
            ];
            if ($punyaSetuju) {
                $nilai['disetujui_pada'] = now();
                $nilai['disetujui_oleh'] = $user->name;
            }
            if ($punyaTujuan) {
                $tj = $tujuanMap[$id] ?? 'proses';
                $nilai['status_tujuan'] = in_array($tj, ['selesai', 'batal'], true) ? $tj : 'proses';
            }
            if ($ada) {
                DB::table('status_sync_persetujuan')->where('order_id', $id)->update($nilai);
            } else {
                DB::table('status_sync_persetujuan')->insert($nilai + ['order_id' => $id, 'created_at' => now()]);
            }
        }

        if ($boleh) {
            app(PerbaruiStatusHeader::class)->hitungUlangOrder($boleh);
        }
    }

    public function batalkan(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin.');

        if (! Schema::hasTable('status_sync_persetujuan')) {
            return response()->json(['ok' => false, 'message' => 'Tabel persetujuan belum ada: jalankan php artisan migrate.'], 500);
        }

        $data = $request->validate([
            'ids'   => 'required|array|min:1|max:500',
            'ids.*' => 'required|string|max:100',
        ]);
        $ids = array_values(array_unique(array_map('trim', $data['ids'])));

        $n = DB::table('status_sync_persetujuan')->whereIn('order_id', $ids)->delete();
        app(PerbaruiStatusHeader::class)->hitungUlangOrder($ids);

        return response()->json(['ok' => true, 'diproses' => $n, 'ditolak' => []]);
    }

    /** @return array<string,array{status:?string,metode:?string}> baris pertama tiap order di biMBA Shop */
    private function dataShop(array $ids): array
    {
        $shop = [];
        foreach (array_chunk($ids, 500) as $potong) {
            foreach (DB::table('bimbashop_orders')->whereIn('order_id', $potong)->orderBy('id')->get(['order_id', 'status', 'payment_method', 'order_date', 'billing_first_name']) as $b) {
                $k = (string) $b->order_id;
                if (! isset($shop[$k])) {
                    $shop[$k] = ['status' => $b->status, 'metode' => $b->payment_method, 'tanggal' => $b->order_date, 'nama' => (string) $b->billing_first_name];
                }
            }
        }

        return $shop;
    }

    /** @return array<string,bool> order yang sudah SUCCESS / SETTLED di Kasdana */
    private function kasdanaLunas(array $ids): array
    {
        $lunas = [];
        foreach (array_chunk($ids, 400) as $potong) {
            $invoice = [];
            foreach ($potong as $id) {
                $invoice[] = $id;
                $invoice[] = 'ID' . $id;
            }
            foreach (DB::table('casdana_transactions')->whereIn('invoice_number', $invoice)->get(['invoice_number', 'status']) as $c) {
                if (StatusSync::kasdanaBayar($c->status)) {
                    $lunas[preg_replace('/^ID/i', '', trim((string) $c->invoice_number))] = true;
                }
            }
        }

        return $lunas;
    }
}
