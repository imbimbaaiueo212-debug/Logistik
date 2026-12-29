<?php

// ====================== SOUVENIR UNIT AKTIF (titipan di Stokis) ======================
// Di-load oleh SouvenirServiceProvider (grup middleware "web").

use App\Modules\Souvenir\Http\Controllers\SouvenirController;
use App\Modules\Souvenir\Http\Controllers\SouvenirPublikController;
use Illuminate\Support\Facades\Route;

Route::prefix('souvenir')->name('souvenir.')->group(function () {
    Route::get('/', [SouvenirController::class, 'index'])->name('index');

    Route::get('/sinkron', [SouvenirController::class, 'sinkronForm'])->name('sinkron');
    Route::post('/sinkron', [SouvenirController::class, 'sinkronSimpan'])->name('sinkron.simpan');
    Route::delete('/periode/{periode}', [SouvenirController::class, 'hapusPeriode'])->name('periode.hapus');

    Route::get('/stokis/{kode}', [SouvenirController::class, 'stokis'])->name('stokis');
    Route::get('/stokis/{kode}/cetak', [SouvenirController::class, 'cetakDaftar'])->name('cetak-daftar');

    Route::post('/serah-terima', [SouvenirController::class, 'serah'])->name('serah');
    Route::post('/serah-terima/{transaksi}/batal', [SouvenirController::class, 'batal'])->name('batal');
    Route::post('/bukti/{batch}/batal', [SouvenirController::class, 'batalBatch'])->name('batal-batch');
    Route::get('/bukti/{batch}', [SouvenirController::class, 'cetakBukti'])->name('bukti');
    Route::get('/riwayat', [SouvenirController::class, 'riwayat'])->name('riwayat');

    Route::get('/export', [SouvenirController::class, 'export'])->name('export');

    Route::get('/foto/{transaksi}', [SouvenirController::class, 'foto'])->name('foto');

    // Link publik per stokis (dikelola admin)
    Route::post('/akses', [SouvenirController::class, 'aksesSimpan'])->name('akses.simpan');
    Route::post('/akses/{akses}/ganti', [SouvenirController::class, 'aksesGanti'])->name('akses.ganti');
    Route::post('/akses/{akses}/matikan', [SouvenirController::class, 'aksesMatikan'])->name('akses.matikan');
});

// ====================== HALAMAN PUBLIK STOKIS (tanpa login) ======================
// Dibebaskan dari WajibLogin lewat daftar BEBAS ('souvenir-stokis/*'). Dibatasi laju per IP.
Route::prefix('souvenir-stokis/{token}')->name('souvenir.publik')->group(function () {
    Route::get('/', [SouvenirPublikController::class, 'tampil'])->middleware('throttle:60,1')->name('');
    Route::post('/pin', [SouvenirPublikController::class, 'pin'])->middleware('throttle:6,1')->name('.pin');
    Route::post('/serah-terima', [SouvenirPublikController::class, 'serah'])->middleware('throttle:20,1')->name('.serah');
    Route::get('/foto/{id}', [SouvenirPublikController::class, 'foto'])->where('id', '[0-9]+')->middleware('throttle:60,1')->name('.foto');
    Route::get('/bukti/{batch}', [SouvenirPublikController::class, 'bukti'])->middleware('throttle:30,1')->name('.bukti');
});
