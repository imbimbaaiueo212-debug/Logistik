<?php

namespace App\Modules\Import\Http\Controllers\Concerns;

use App\Modules\Import\Services\CasdanaStatusSync;
use App\Modules\Import\Services\ShopMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Sinkron setelah import (status Casdana -> processing, pembatalan, pencocokan Manual) dalam LANGKAH KECIL.
 * Dipanggil berulang dari halaman import (AJAX), supaya tiap permintaan singkat dan tidak kena Request Timeout.
 *
 * langkah = status  (offset)  naikkan order Shop yang Casdana-nya sukses, 1.000 invoice per permintaan
 *           batal             batalkan order on-hold gateway yang tidak dibayar 1x24 jam
 *           manual  (offset)  pencocokan Manual: Casdana = 300 order Majalah per permintaan; Shop = sekali jalan
 */
trait SinkronBertahap
{
    protected function sinkronBertahap(Request $request, string $mode)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '768M');

        $langkah = (string) $request->input('langkah');
        $offset  = max(0, (int) $request->input('offset', 0));

        try {
            $sync = app(CasdanaStatusSync::class);

            if ($langkah === 'status') {
                // Langkah ini sudah tidak mengubah apa pun (naikkan() selalu 0). Dulu tetap memuat SEMUA invoice Kasdana
                // sukses lalu mengulang per 1.000 baris: puluhan permintaan berat tanpa hasil. Sekarang langsung selesai.
                return response()->json(['ok' => true, 'selesai' => true, 'offset' => 0, 'total' => 0, 'diubah' => 0]);
            }

            if ($langkah === 'batal') {
                $n = $sync->batalkanBelumBayar();

                // langkah terakhir: hitung ulang status sync di tabel Jakarta/Logistik (status Shop/Kasdana tidak diubah)
                $header = 0;
                foreach (app(\App\Modules\Import\Services\PerbaruiStatusHeader::class)->perbarui() as $t) {
                    $header += $t['status_diubah'];
                }

                return response()->json(['ok' => true, 'selesai' => true, 'dibatalkan' => $n, 'header_diperbarui' => $header]);
            }

            if ($langkah === 'manual') {
                if ($mode === 'casdana') {
                    $kunci = 'sinkron_manual_ids_' . (auth()->id() ?: 'x');
                    $daftar = $offset === 0 ? null : Cache::get($kunci);
                    if ($daftar === null) {
                        $daftar = $this->daftarOrderIdMajalah();
                        Cache::put($kunci, $daftar, now()->addHour());
                    }
                    $total = count($daftar);
                    $hasil = $this->syncManualFromBimbashopCasdana(array_slice($daftar, $offset, 300));
                    $next  = $offset + 300;
                    if ($next >= $total) {
                        Cache::forget($kunci);
                    }
                    Log::info('Sinkron Manual (bertahap) offset ' . $offset . '/' . $total . ': ' . json_encode($hasil));

                    return response()->json(['ok' => true, 'selesai' => $next >= $total, 'offset' => $next, 'total' => $total, 'diperbarui' => $hasil['updated'] ?? 0]);
                }

                $hasil = app(ShopMatcher::class)->syncManual();
                Log::info('Pencocokan Manual dengan biMBA Shop: ' . json_encode($hasil));

                return response()->json(['ok' => true, 'selesai' => true, 'cocok' => $hasil['cocok'] ?? 0, 'menunggu' => $hasil['menunggu'] ?? 0]);
            }

            return response()->json(['ok' => false, 'message' => 'Langkah tidak dikenal.'], 422);
        } catch (\Throwable $e) {
            Log::error("Sinkron bertahap ({$langkah}) gagal: " . $e->getMessage());

            return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
