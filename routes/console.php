<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ---------------------------------------------------------------------------------------------
// Sync Data di latar belakang (Jakarta / Logistik). Dijalankan cron tiap menit lewat
//   php artisan schedule:run
// Tiap menit mengerjakan batch sebanyak yang muat dalam ~50 detik, progres tersimpan di tabel sync_proses.
// ---------------------------------------------------------------------------------------------
Artisan::command('sync:jalankan {--detik=50}', function () {
    $svc = app(\App\Modules\Order\Services\SyncProsesService::class);
    $svc->catatCron();
    if (! \Illuminate\Support\Facades\Schema::hasTable('sync_proses')) {
        $this->warn('Tabel sync_proses belum ada (jalankan SQL 41).');

        return;
    }
    $n = $svc->jalankanSampai(max(5, (int) $this->option('detik')));
    $this->info("Batch dikerjakan: {$n}");
})->purpose('Kerjakan Sync Data Jakarta/Logistik yang sedang berjalan di latar belakang');

\Illuminate\Support\Facades\Schedule::command('sync:jalankan')->everyMinute()->withoutOverlapping(5);
