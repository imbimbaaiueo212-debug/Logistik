<?php

// ====================== PACKING ======================
// Di-load oleh PackingServiceProvider (grup middleware "web").

use Illuminate\Support\Facades\Route;
use App\Modules\Packing\Http\Controllers\PackingController;
use App\Modules\Packing\Http\Controllers\PackingManualController;
use App\Modules\Packing\Http\Controllers\PackingPasifController;
use App\Modules\Packing\Http\Controllers\PackingRumahController;

    // ====================== PACKING ======================
Route::prefix('packing')->group(function () {

    Route::get('/', [PackingController::class, 'index'])
        ->name('packing.index');

    Route::get('/jakarta-aktif', [PackingController::class, 'jakartaAktif'])
        ->name('packing.jakarta.aktif');

    Route::get('/jakarta-pasif', [PackingPasifController::class, 'jakartaPasif'])
        ->name('packing.jakarta-pasif');

    // DLC, EBT, INV, BSS, Logistik Aktif, Logistik Pasif (dari QC Lolos). Harus di atas route {id}.
    Route::get('/rumah/{sumber}', [PackingRumahController::class, 'index'])
        ->where('sumber', '[a-z-]+')->name('packing.rumah');
    Route::put('/rumah-update/{id}', [PackingRumahController::class, 'update'])
        ->whereNumber('id')->name('packing.rumah.update');

    // ← PASTIKAN BARIS INI ADA
    Route::put('/pasif/{id}', [PackingPasifController::class, 'updatePasif'])
        ->name('packing.pasif.update');

    Route::put('/{id}', [PackingController::class, 'update'])
        ->name('packing.update');

    Route::post('/store', [PackingController::class, 'store'])
        ->name('packing.store');

    // ===== ORDER MANUAL =====
    Route::get('/order-manual', [PackingManualController::class, 'orderManual'])
        ->name('packing.order-manual');

    Route::put('/order-manual/{id}', [PackingManualController::class, 'updateManual'])
        ->name('packing.order-manual.update');
});
