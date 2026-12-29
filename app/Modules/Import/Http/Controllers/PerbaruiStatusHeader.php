<?php

namespace App\Modules\Import\Services;

use App\Modules\Import\Support\StatusSync;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Isi tiga kolom status di tabel hasil sync Jakarta & Logistik:
 *
 *   status_shop    <- status order di bimbashop_orders, DISALIN APA ADANYA (baris pertama order itu)
 *   status_kasdana <- status transaksi di casdana_transactions, DISALIN APA ADANYA
 *                     (bila ada transaksi SUCCESS/SETTLED, itu yang dipakai; kalau tidak, transaksi terbaru)
 *   status_sync    <- dihitung oleh StatusSync dari status Shop + status Kasdana + persetujuan admin
 *
 * Yang TIDAK dilakukan lagi: mengubah status di biMBA Shop atau Kasdana, dan menimpa kolom status_pesan /
 * status_pembayaran (keduanya tetap seperti saat baris dibuat). payment_date hanya diisi bila masih kosong
 * dan Kasdana sudah SUCCESS/SETTLED (data tanggal, bukan status).
 *
 * Berlaku untuk semua order (sejak Januari), tanpa batas tanggal.
 * Aman dijalankan berulang; hanya baris yang nilainya berubah yang ditulis.
 */
class PerbaruiStatusHeader
{
    /** Semua tabel header hasil sync. Tabel yang belum ada (atau belum dimigrasi) dilewati. */
    public const TABEL = [
        'jakarta_aktif', 'jakarta_pasif', 'jakarta_dlc', 'jakarta_ebt', 'jakarta_inv', 'jakarta_bss',
        'logistik_aktif', 'logistik_pasif',
    ];

    /**
     * Hitung ulang semua baris.
     *
     * @param array<int,string>|null $tabel  batasi ke tabel tertentu (default: semua)
     * @return array<string,array{dicek:int,status_diubah:int,bayar_diubah:int}>
     */
    public function perbarui(?array $tabel = null): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '768M');

        $hasil = $this->kerjakan($tabel ?? self::TABEL, null, false, null);
        Log::info('PerbaruiStatusHeader: ' . json_encode($hasil));

        return $hasil;
    }

    /**
     * Hitung hanya baris yang status_sync-nya masih kosong (baris baru dari sync, atau sebelum perintah pertama dijalankan).
     * Dibatasi agar halaman tidak lambat; sisanya dikerjakan perintah `php artisan shop:sync-status`.
     */
    public function lengkapiKosong(int $batas = 2000): int
    {
        $n = 0;
        foreach ($this->kerjakan(self::TABEL, null, true, $batas) as $r) {
            $n += $r['dicek'];
        }

        return $n;
    }

    /** Hitung ulang semua baris milik order tertentu (dipakai setelah admin menyetujui / membatalkan persetujuan). */
    public function hitungUlangOrder(array $orderIds): int
    {
        $orderIds = array_values(array_unique(array_filter(array_map(fn ($v) => trim((string) $v), $orderIds), fn ($v) => $v !== '')));
        if (! $orderIds) {
            return 0;
        }

        $n = 0;
        foreach ($this->kerjakan(self::TABEL, $orderIds, false, null) as $r) {
            $n += $r['status_diubah'];
        }

        return $n;
    }

    /**
     * @param array<int,string>      $tabel
     * @param array<int,string>|null $hanyaOrder  batasi ke order_id tertentu
     * @return array<string,array{dicek:int,status_diubah:int,bayar_diubah:int}>
     */
    private function kerjakan(array $tabel, ?array $hanyaOrder, bool $hanyaKosong, ?int $batas): array
    {
        $hasil = [];
        $disetujui = $this->persetujuan();
        $kasdana = null; // dimuat sekali, hanya bila ada tabel yang perlu dikerjakan

        foreach ($tabel as $t) {
            if (! Schema::hasTable($t) || ! Schema::hasColumn($t, 'id_pesan') || ! Schema::hasColumn($t, 'status_sync')) {
                continue;
            }

            $punyaTanggal = Schema::hasColumn($t, 'payment_date');
            $kolom = array_values(array_filter(['id', 'id_pesan', 'status_pesan', 'status_shop', 'status_kasdana', 'status_sync', $punyaTanggal ? 'payment_date' : null]));
            $r = ['dicek' => 0, 'status_diubah' => 0, 'bayar_diubah' => 0];

            $q = DB::table($t)->select($kolom)->whereNotNull('id_pesan');
            if ($hanyaOrder !== null) {
                $q->whereIn('id_pesan', $hanyaOrder);
            }
            if ($hanyaKosong) {
                $q->whereNull('status_sync');
                if ($batas !== null && $batas > 0) {
                    $q->limit($batas);
                }
                // limit + chunkById tidak cocok: ambil sekali saja
                $rowsSekali = $q->orderBy('id')->get();
                if ($rowsSekali->isNotEmpty()) {
                    // hanya transaksi Kasdana milik order-order ini (jangan muat semua transaksi tiap halaman dibuka)
                    $kasdanaBaris = $this->kasdanaPeta($rowsSekali->pluck('id_pesan')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all());
                    $this->prosesBaris($t, $rowsSekali, $kasdanaBaris, $disetujui, $punyaTanggal, $r);
                }
                $hasil[$t] = $r;
                continue;
            }

            if ($hanyaOrder !== null) {
                $rows = $q->orderBy('id')->get();
                if ($rows->isNotEmpty()) {
                    $kasdanaOrder = $this->kasdanaPeta($hanyaOrder);
                    $this->prosesBaris($t, $rows, $kasdanaOrder, $disetujui, $punyaTanggal, $r);
                }
                $hasil[$t] = $r;
                continue;
            }

            $kasdana ??= $this->kasdanaPeta(null);
            $q->orderBy('id')->chunkById(500, function ($rows) use ($t, &$kasdana, $disetujui, $punyaTanggal, &$r) {
                $this->prosesBaris($t, $rows, $kasdana, $disetujui, $punyaTanggal, $r);
            });

            $hasil[$t] = $r;
        }

        return $hasil;
    }

    private function prosesBaris(string $t, $rows, array $kasdana, array $disetujui, bool $punyaTanggal, array &$r): void
    {
        $ids = $rows->pluck('id_pesan')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        if (! $ids) {
            return;
        }

        // status + metode bayar Shop per order: baris pertama (urut id), sama seperti saat header dibuat
        $shop = [];
        foreach (array_chunk($ids, 500) as $potong) {
            foreach (DB::table('bimbashop_orders')->whereIn('order_id', $potong)->orderBy('id')->get(['order_id', 'status', 'payment_method']) as $b) {
                $k = (string) $b->order_id;
                if (! array_key_exists($k, $shop)) {
                    $shop[$k] = ['status' => $b->status, 'metode' => $b->payment_method];
                }
            }
        }

        foreach ($rows as $row) {
            $r['dicek']++;
            $idp = trim((string) $row->id_pesan);

            $statusShop = isset($shop[$idp]) && $shop[$idp]['status'] !== null ? mb_substr(trim((string) $shop[$idp]['status']), 0, 50) : null;
            $k          = $kasdana[$idp] ?? null;
            $bayar      = (bool) ($k['bayar'] ?? false);
            // tidak ada data Shop (mis. dihapus): pakai status yang tersimpan saat header dibuat
            $dasar      = $statusShop ?? $row->status_pesan;

            $baru = [
                'status_shop'    => $statusShop,
                'status_kasdana' => $k['status'] ?? null,
                'status_sync'    => StatusSync::hitung($dasar, $shop[$idp]['metode'] ?? null, $bayar, $disetujui[$idp] ?? false),
            ];

            if ($punyaTanggal && $bayar && empty($row->payment_date) && ! empty($k['tanggal'])) {
                $baru['payment_date'] = $k['tanggal'];
            }

            $ubah = [];
            foreach ($baru as $kolom => $nilai) {
                if ((string) ($row->{$kolom} ?? '') !== (string) ($nilai ?? '') || (($row->{$kolom} ?? null) === null) !== ($nilai === null)) {
                    $ubah[$kolom] = $nilai;
                }
            }

            if ($ubah) {
                if (array_key_exists('status_kasdana', $ubah)) {
                    $r['bayar_diubah']++;
                }
                DB::table($t)->where('id', $row->id)->update($ubah);
                $r['status_diubah']++;
            }
        }
    }

    /** @return array<string,string> order_id => status tujuan (proses / selesai / batal) yang disetujui admin */
    private function persetujuan(): array
    {
        if (! Schema::hasTable('status_sync_persetujuan')) {
            return [];
        }

        $q = DB::table('status_sync_persetujuan');
        if (Schema::hasColumn('status_sync_persetujuan', 'disetujui_pada')) {
            $q->whereNotNull('disetujui_pada'); // draft (belum disetujui) tidak dihitung
        }
        if (! Schema::hasColumn('status_sync_persetujuan', 'status_tujuan')) {
            return $q->pluck('order_id')->mapWithKeys(fn ($v) => [trim((string) $v) => StatusSync::PROSES])->all();
        }

        return $q->pluck('status_tujuan', 'order_id')
            ->mapWithKeys(fn ($v, $k) => [trim((string) $k) => in_array($v, [StatusSync::SELESAI, StatusSync::BATAL], true) ? $v : StatusSync::PROSES])->all();
    }

    /**
     * Peta Kasdana per order (kunci = invoice tanpa prefix "ID").
     * Transaksi SUCCESS/SETTLED diutamakan (yang terbaru); bila tidak ada, transaksi terbaru apa adanya.
     *
     * @param array<int,string>|null $hanyaOrder  null = semua transaksi
     * @return array<string,array{status:string,tanggal:?string,bayar:bool}>
     */
    private function kasdanaPeta(?array $hanyaOrder): array
    {
        $peta = [];
        $q = DB::table('casdana_transactions')->select('id', 'invoice_number', 'status', 'payment_date');

        if ($hanyaOrder !== null) {
            $invoice = [];
            foreach ($hanyaOrder as $id) {
                $invoice[] = $id;
                $invoice[] = 'ID' . $id;
            }
            $q->whereIn('invoice_number', $invoice);
        }

        $q->orderBy('id')->chunkById(5000, function ($rows) use (&$peta) {
            foreach ($rows as $c) {
                $k = CasdanaStatusSync::normalizeInvoice($c->invoice_number);
                if ($k === '') {
                    continue;
                }
                $bayar = StatusSync::kasdanaBayar($c->status);
                if (isset($peta[$k]) && $peta[$k]['bayar'] && ! $bayar) {
                    continue; // yang sudah dibayar tidak digeser oleh transaksi lain yang belum dibayar
                }
                $peta[$k] = [
                    'status'  => mb_substr(strtoupper(trim((string) $c->status)), 0, 50),
                    'tanggal' => $c->payment_date ? (string) $c->payment_date : null,
                    'bayar'   => $bayar,
                ];
            }
        });

        return $peta;
    }
}
