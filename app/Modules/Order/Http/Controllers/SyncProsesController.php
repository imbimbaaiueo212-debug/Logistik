<?php

namespace App\Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Order\Models\SyncProses;
use App\Modules\Order\Services\SyncProsesService;
use App\Modules\Order\Support\SyncAlur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/** Titik masuk halaman untuk Sync Data di latar belakang (mulai, status, lanjutkan, batal). */
class SyncProsesController extends Controller
{
    public function __construct(private SyncProsesService $svc)
    {
    }

    public function mulai(Request $request, string $jenis)
    {
        if (! SyncAlur::valid($jenis)) {
            return response()->json(['ok' => false, 'pesan' => 'Jenis sync tidak dikenal.'], 404);
        }
        if (! Schema::hasTable('sync_proses')) {
            return response()->json(['ok' => false, 'pesan' => 'Tabel sync_proses belum ada. Jalankan SQL 41 di phpMyAdmin dulu.'], 500);
        }

        $u = $request->user();
        $p = $this->svc->mulai($jenis, $u?->id, $u?->name ?? $u?->nama ?? null);

        return $this->status();
    }

    /** Dipanggil halaman tiap beberapa detik selama ada proses aktif. */
    public function status(?Request $request = null)
    {
        if (! Schema::hasTable('sync_proses')) {
            return response()->json(['ok' => true, 'proses' => [], 'terakhir' => [], 'cron' => false, 'tabel' => false]);
        }

        $aktif = $this->svc->aktif()->map(fn ($p) => $this->svc->ringkas($p))->values();

        $terakhir = SyncProses::whereIn('status', ['selesai', 'batal'])
            ->where('selesai_at', '>=', now()->subDay())
            ->orderByDesc('id')->limit(2)->get()
            ->map(fn ($p) => $this->svc->ringkas($p))->values();

        return response()->json(['ok' => true, 'tabel' => true, 'cron' => $this->svc->cronHidup(), 'proses' => $aktif, 'terakhir' => $terakhir]);
    }

    /**
     * Dorongan dari halaman yang sedang terbuka: hanya bekerja bila cron belum terdeteksi hidup,
     * jadi sync tetap maju (selama ada halaman terbuka) walau cron belum dipasang.
     */
    public function tick(SyncProses $proses)
    {
        if (! $this->svc->cronHidup() && $proses->status === 'jalan') {
            $this->svc->langkah($proses);
        }

        return $this->status();
    }

    public function lanjutkan(SyncProses $proses)
    {
        $this->svc->lanjutkan($proses);

        return $this->status();
    }

    public function batal(SyncProses $proses)
    {
        $this->svc->batal($proses);

        return $this->status();
    }
}
