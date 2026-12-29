<?php

namespace App\Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Order\Models\JakartaAktif;
use App\Modules\Order\Models\JakartaPasif;
use App\Modules\Order\Models\LogistikAktif;
use App\Modules\Order\Models\LogistikPasif;
use App\Modules\Order\Support\RumahJakarta;
use App\Modules\Master\Models\UnitNamaMismatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menu Penjualan: dua halaman saja.
 *
 *  Jakarta  : satu halaman berisi SEMUA rumah (JKT, JKTP, DLC, EBT, INV, BSS), bisa difilter per rumah.
 *             JKT -> tabel jakarta_aktif | JKTP, DLC, EBT, INV, BSS -> tabel jakarta_pasif (kolom jenis)
 *  Logistik : satu halaman berisi SEMUA vendor (SKU LG), bisa difilter Vendor Aktif / Vendor Pasif.
 *             Aktif -> tabel logistik_aktif | Pasif -> tabel logistik_pasif (dipisah oleh Database Stokis saat sync)
 *
 * Tiap rumah / vendor tetap punya wadah (tabel) dan Rekap Aktual sendiri. Daftar di halaman ini hanyalah
 * gabungan (UNION) dari wadah-wadah itu. Proses massal & rekap berjalan per rumah / vendor, jadi harus
 * memilih rumah / vendor dulu sebelum memproses.
 */
class PenjualanController extends Controller
{
    public const RUMAH_JAKARTA = ['JKT', 'JKTP', 'DLC', 'EBT', 'INV', 'BSS'];
    public const VENDOR        = ['AKTIF', 'PASIF'];

    // =====================================================================
    // JAKARTA
    // =====================================================================
    public function jakarta(Request $request)
    {
        // ?jenis= dipertahankan agar redirect lama (setelah proses Pasif) tetap jalan
        $rumah = strtoupper(trim((string) $request->query('rumah', $request->query('jenis', ''))));
        if (! in_array($rumah, self::RUMAH_JAKARTA, true)) {
            $rumah = '';
        }

        $this->lengkapiStatusSync();

        $relasi = ['items.product', 'casdana' => fn ($q) => $q->select('id', 'invoice_number', 'payment_date', 'amount', 'status', 'payment_channel', 'customer')];

        // Sumber data: tiap rumah punya tabel sendiri, ditampilkan bergabung di satu halaman.
        $sumber = [];

        if ($rumah === '' || $rumah === 'JKT') {
            $sumber['aktif'] = ['kelas' => JakartaAktif::class, 'rel' => $relasi, 'saring' => null];
        }

        // jakarta_pasif: JKTP, ditambah order lama DLC/EBT/INV/BSS yang sudah terlanjur diproses di sini
        if ($rumah === '' || in_array($rumah, JakartaPasifController::JENIS_PASIF, true)) {
            $sumber['pasif'] = [
                'kelas'  => JakartaPasif::class,
                'rel'    => $relasi,
                'saring' => function ($q) use ($rumah) {
                    if ($rumah !== '') {
                        $q->where(function ($x) use ($rumah) {
                            $x->where('jenis', $rumah);
                            if ($rumah === 'JKTP') {
                                $x->orWhereNull('jenis'); // data lama tanpa jenis dianggap JKTP
                            }
                        });
                    }
                },
            ];
        }

        foreach (RumahJakarta::BARU as $k) {
            if ($rumah === '' || $rumah === $k) {
                $sumber[strtolower($k)] = ['kelas' => RumahJakarta::header($k), 'rel' => $relasi, 'saring' => null];
            }
        }

        $data = $this->gabungBanyak(
            $request,
            $sumber,
            fn ($m, $kunci) => $kunci === 'aktif' ? 'JKT' : ($m->jenis ?: strtoupper($kunci === 'pasif' ? 'JKTP' : $kunci))
        );

        $kolom = fn (string $k) => $this->daftarDistinct(
            array_map(fn ($r) => RumahJakarta::header($r), RumahJakarta::SEMUA),
            $k
        );

        $mismatchNoCab = UnitNamaMismatch::where('is_resolved', false)
            ->pluck('no_cab')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->flip()
            ->all();

        return view('order::penjualan.jakarta', [
            'data'            => $data,
            'rumah'           => $rumah,
            'listStatusBayar' => $kolom('status_pembayaran'),
            'listChannel'     => $kolom('jenis_bank'),
            'listPesanan'     => $kolom('pesanan'),
            'listNamaUnit'    => $kolom('nama_unit'),
            'listGrup'        => $kolom('grup'),
            'mismatchNoCab'   => $mismatchNoCab,
            'persetujuan'     => $this->persetujuan($data),
        ]);
    }

    // =====================================================================
    // LOGISTIK
    // =====================================================================
    public function logistik(Request $request)
    {
        $vendor = strtoupper(trim((string) $request->query('vendor', '')));
        if (! in_array($vendor, self::VENDOR, true)) {
            $vendor = '';
        }

        $this->lengkapiStatusSync();

        $data = $this->gabung(
            $request,
            $vendor === '' || $vendor === 'AKTIF' ? LogistikAktif::class : null,
            $vendor === '' || $vendor === 'PASIF' ? LogistikPasif::class : null,
            null,
            ['items.product', 'casdana' => fn ($q) => $q->select('id', 'invoice_number', 'payment_date', 'amount', 'status', 'payment_channel', 'customer')],
            ['items.product', 'casdana' => fn ($q) => $q->select('id', 'invoice_number', 'payment_date', 'amount', 'status', 'payment_channel', 'customer')],
            fn ($m, $sumber) => $sumber === 'aktif' ? 'AKTIF' : 'PASIF'
        );

        $kolom = fn (string $k) => $this->daftarDistinct([LogistikAktif::class, LogistikPasif::class], $k);

        $mismatchNoCab = UnitNamaMismatch::where('is_resolved', false)
            ->pluck('no_cab')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->flip()
            ->all();

        return view('order::penjualan.logistik', [
            'data'            => $data,
            'vendor'          => $vendor,
            'listStatusBayar' => $kolom('status_pembayaran'),
            'listPesanan'     => $kolom('pesanan'),
            'listNamaUnit'    => $kolom('nama_unit'),
            'listGrup'        => $kolom('grup'),
            'mismatchNoCab'   => $mismatchNoCab,
            'persetujuan'     => $this->persetujuan($data),
        ]);
    }

    // =====================================================================
    // Halaman lama diarahkan ke halaman gabungan (agar semua redirect lama tetap mendarat di sini)
    // =====================================================================
    public function keJakartaAktif(Request $request)
    {
        return redirect()->route('penjualan.jakarta', array_merge($request->query(), ['rumah' => 'JKT']));
    }

    public function keJakartaPasif(Request $request)
    {
        $q = $request->query();
        if (! empty($q['jenis'])) {
            $q['rumah'] = $q['jenis'];
            unset($q['jenis']);
        }

        return redirect()->route('penjualan.jakarta', $q);
    }

    public function keLogistikAktif(Request $request)
    {
        return redirect()->route('penjualan.logistik', array_merge($request->query(), ['vendor' => 'AKTIF']));
    }

    public function keLogistikPasif(Request $request)
    {
        return redirect()->route('penjualan.logistik', array_merge($request->query(), ['vendor' => 'PASIF']));
    }

    // =====================================================================
    // SYNC SATU TOMBOL: tarik semua rumah (JKT, JKTP, DLC, EBT, INV, BSS) dari biMBA Shop + Casdana
    //   JKT                       -> JakartaAktifController::syncJktFromBimbashop
    //   JKTP, DLC, EBT, INV, BSS  -> JakartaPasifController::syncJktPasifFromBimbashop
    //   Kalender PUW              -> KalenderPuwController::syncKeJakartaAktif (data PUW, bukan Korwil)
    // Logika tiap sync TIDAK diubah; di sini hanya dijalankan berurutan lalu pesannya digabung.
    // =====================================================================
    public function syncJakartaSemua()
    {
    // Sync order besar: jangan dibatasi 60 detik bawaan PHP
    @set_time_limit(0);
    @ini_set('memory_limit', '1024M');

        $langkah = [
            'JKT'                        => [JakartaAktifController::class, 'syncJktFromBimbashop'],
            'JKTP / DLC / EBT / INV / BSS' => [JakartaPasifController::class, 'syncJktPasifFromBimbashop'],
            'Kalender PUW'               => [\App\Modules\Kalender\Http\Controllers\KalenderPuwController::class, 'syncKeJakartaAktif'],
        ];

        // Rapikan data lama: wallet -> DEPOSIT, other -> LICENSI (sebelumnya MANUAL)
        foreach (array_map(fn ($r) => RumahJakarta::header($r), RumahJakarta::SEMUA) as $kelas) {
            try {
                $kelas::where('status_pembayaran', 'MANUAL')->whereRaw("LOWER(TRIM(jenis_bank)) = 'wallet'")->update(['status_pembayaran' => 'DEPOSIT']);
                $kelas::where('status_pembayaran', 'MANUAL')->whereRaw("LOWER(TRIM(jenis_bank)) = 'other'")->update(['status_pembayaran' => 'LICENSI']);
            } catch (\Throwable $e) {
                \Log::warning('Backfill status bayar gagal: ' . $e->getMessage());
            }
        }

        $sukses = [];
        $gagal  = [];

        foreach ($langkah as $label => [$kelas, $metode]) {
            try {
                app($kelas)->{$metode}();
                $pesan = session('success');
                $sukses[] = '<strong>' . $label . '</strong><br>' . ($pesan ?: 'Selesai.');
            } catch (\Throwable $e) {
                \Log::error("Sync Jakarta ({$label}) gagal: " . $e->getMessage());
                $gagal[] = "{$label}: " . $e->getMessage();
            }
        }

        $redirect = redirect()->route('penjualan.jakarta');

        if ($sukses) {
            $redirect->with('success', implode('<hr class="my-2">', $sukses));
        }
        if ($gagal) {
            $redirect->with('error', '❌ Sync gagal:<br>• ' . implode('<br>• ', array_map('e', $gagal)));
        }

        return $redirect;
    }

    // =====================================================================
    // SYNC PER BATCH (dipanggil berulang dari tombol Sync Data lewat AJAX).
    // Tiap permintaan hanya memproses sebagian kecil order, jadi tidak kena Request Timeout
    // walau data biMBA Shop sudah jutaan baris. Logika pembuatan data sama dengan sync lama.
    //   langkah = mulai | jkt | pasif | puw
    //   setelah = order_id terakhir dari batch sebelumnya (untuk jkt / pasif)
    // =====================================================================
    public function syncJakartaBatch(Request $request)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $langkah = (string) $request->input('langkah');
        $setelah = $request->input('setelah');
        $limit   = 50;

        try {
            if ($langkah === 'mulai') {
                // Rapikan data lama: wallet -> DEPOSIT, other -> LICENSI (sebelumnya MANUAL)
                foreach (array_map(fn ($r) => RumahJakarta::header($r), RumahJakarta::SEMUA) as $kelas) {
                    try {
                        $kelas::where('status_pembayaran', 'MANUAL')->whereRaw("LOWER(TRIM(jenis_bank)) = 'wallet'")->update(['status_pembayaran' => 'DEPOSIT']);
                        $kelas::where('status_pembayaran', 'MANUAL')->whereRaw("LOWER(TRIM(jenis_bank)) = 'other'")->update(['status_pembayaran' => 'LICENSI']);
                    } catch (\Throwable $e) {
                        \Log::warning('Backfill status bayar gagal: ' . $e->getMessage());
                    }
                }

                return response()->json(['ok' => true, 'selesai' => true]);
            }

            if ($langkah === 'jkt' || $langkah === 'pasif') {
                $kontroler = $langkah === 'jkt'
                    ? app(JakartaAktifController::class)
                    : app(JakartaPasifController::class);
                $kontroler->batasSync = ['setelah' => $setelah, 'limit' => $limit];

                $langkah === 'jkt'
                    ? $kontroler->syncJktFromBimbashop()
                    : $kontroler->syncJktPasifFromBimbashop();

                session()->forget(['success', 'error']);

                return response()->json(['ok' => true] + $kontroler->hasilBatch);
            }

            if ($langkah === 'puw') {
                app(\App\Modules\Kalender\Http\Controllers\KalenderPuwController::class)->syncKeJakartaAktif();
                $pesan = session('success');
                session()->forget(['success', 'error']);

                return response()->json(['ok' => true, 'selesai' => true, 'pesan' => $pesan ?: 'Selesai.']);
            }

            return response()->json(['ok' => false, 'pesan' => 'Langkah tidak dikenal.'], 422);
        } catch (\Throwable $e) {
            \Log::error("Sync Jakarta batch ({$langkah}) gagal: " . $e->getMessage());

            return response()->json(['ok' => false, 'pesan' => $e->getMessage()], 500);
        }
    }

    // =====================================================================
    // SYNC LOGISTIK PER BATCH (tombol Sync Data di halaman Logistik, lewat AJAX).
    //   langkah = aktif | pasif ; setelah = order_id terakhir dari batch sebelumnya
    // =====================================================================
    public function syncLogistikBatch(Request $request)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $langkah = (string) $request->input('langkah');
        $setelah = $request->input('setelah');

        try {
            if (! in_array($langkah, ['aktif', 'pasif'], true)) {
                return response()->json(['ok' => false, 'pesan' => 'Langkah tidak dikenal.'], 422);
            }

            $kontroler = $langkah === 'aktif'
                ? app(LogistikAktifController::class)
                : app(LogistikPasifController::class);
            $kontroler->batasSync = ['setelah' => $setelah, 'limit' => 50];
            $kontroler->syncLgFromBimbashop();

            session()->forget(['success', 'error']);

            return response()->json(['ok' => true] + $kontroler->hasilBatch);
        } catch (\Throwable $e) {
            \Log::error("Sync Logistik batch ({$langkah}) gagal: " . $e->getMessage());

            return response()->json(['ok' => false, 'pesan' => $e->getMessage()], 500);
        }
    }

    // =====================================================================
    // Helper
    // =====================================================================

    /** Baris baru hasil sync belum punya status_sync: hitung (dibatasi agar halaman tetap cepat). Gagal = diabaikan. */
    private function lengkapiStatusSync(): void
    {
        try {
            app(\App\Modules\Import\Services\PerbaruiStatusHeader::class)->lengkapiKosong(2000);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Persetujuan admin untuk order di halaman ini, kuncinya order_id (= id_pesan). */
    private function persetujuan($data)
    {
        if (! Schema::hasTable('status_sync_persetujuan')) {
            return collect();
        }
        $ids = $data->getCollection()->pluck('id_pesan')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();

        return $ids ? DB::table('status_sync_persetujuan')->whereIn('order_id', $ids)
            ->get()->keyBy('order_id') : collect();
    }

    /** Filter yang sama dengan halaman lama; kolomnya ada di semua tabel Jakarta & Logistik. */
    private function terapkanFilter($q, Request $r): void
    {
        foreach (['id_pesan', 'kirim', 'nama_unit', 'pesanan'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, 'like', '%' . $r->input($f) . '%');
            }
        }
        foreach (['status_pembayaran', 'status_pesan', 'status_sync', 'validasi', 'grup', 'jenis_bank'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->input($f));
            }
        }
        if ($r->filled('start_date')) {
            $q->whereDate('tgl_pesan', '>=', $r->start_date);
        }
        if ($r->filled('end_date')) {
            $q->whereDate('tgl_pesan', '<=', $r->end_date);
        }
    }

    /**
     * Gabungkan dua tabel (aktif & pasif) menjadi satu daftar berhalaman, urut Order Date.
     * Dipakai halaman Logistik. Halaman Jakarta memakai gabungBanyak() karena sumbernya lebih dari dua.
     */
    private function gabung(Request $request, ?string $kelasAktif, ?string $kelasPasif, ?\Closure $saringPasif, array $relAktif, array $relPasif, \Closure $labelRumah)
    {
        $sumber = [];

        if ($kelasAktif) {
            $sumber['aktif'] = ['kelas' => $kelasAktif, 'rel' => $relAktif, 'saring' => null];
        }
        if ($kelasPasif) {
            $sumber['pasif'] = ['kelas' => $kelasPasif, 'rel' => $relPasif, 'saring' => $saringPasif];
        }

        return $this->gabungBanyak($request, $sumber, $labelRumah);
    }

    /**
     * Gabungkan BANYAK tabel menjadi satu daftar berhalaman, urut Order Date.
     * Yang di-UNION hanya id + tgl_pesan; model lengkap dimuat per halaman dari tabelnya masing-masing.
     * Tiap baris diberi atribut: sumber (kunci sumber, mis. 'aktif'|'pasif'|'dlc') dan rumah (label badge).
     *
     * @param array<string, array{kelas: string, rel: array, saring: ?\Closure}> $sumber
     */
    private function gabungBanyak(Request $request, array $sumber, \Closure $labelRumah)
    {
        $perPage = (int) $request->get('per_page', 50);
        $perPage = in_array($perPage, [5, 10, 20, 50, 100, 200, 500], true) ? $perPage : 50;

        $subs = [];

        foreach ($sumber as $kunci => $def) {
            $q = $def['kelas']::query();
            $this->terapkanFilter($q, $request);
            if (! empty($def['saring'])) {
                ($def['saring'])($q);
            }
            $subs[] = $q->select('id', 'tgl_pesan')->selectRaw("'{$kunci}' as sumber")->toBase();
        }

        $union = array_shift($subs);
        foreach ($subs as $s) {
            $union->unionAll($s);
        }

        $page = DB::query()
            ->fromSub($union, 'u')
            ->orderBy('tgl_pesan')
            ->orderBy('sumber')
            ->orderBy('id')
            ->paginate($perPage)
            ->appends($request->query());

        $rows = $page->getCollection();

        // muat model lengkap per sumber
        $dimuat = [];
        foreach ($sumber as $kunci => $def) {
            $ids = $rows->where('sumber', $kunci)->pluck('id')->all();
            $dimuat[$kunci] = $ids
                ? $def['kelas']::with($def['rel'])->whereIn('id', $ids)->get()->keyBy('id')
                : collect();
        }

        $page->setCollection(
            $rows->map(function ($r) use ($dimuat, $labelRumah) {
                $m = isset($dimuat[$r->sumber]) ? $dimuat[$r->sumber]->get($r->id) : null;
                if (! $m) {
                    return null;
                }
                $m->setAttribute('sumber', $r->sumber);
                $m->setAttribute('rumah', $labelRumah($m, $r->sumber));

                return $m;
            })->filter()->values()
        );

        return $page;
    }

    /** Nilai unik satu kolom dari beberapa tabel, untuk isi dropdown filter. */
    private function daftarDistinct(array $kelas, string $kolom)
    {
        return collect($kelas)
            ->flatMap(fn ($k) => $k::select($kolom)
                ->whereNotNull($kolom)
                ->where($kolom, '!=', '')
                ->distinct()
                ->pluck($kolom))
            ->unique()
            ->sort()
            ->values();
    }
}
