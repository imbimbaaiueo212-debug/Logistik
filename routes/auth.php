<?php

// ====================== AUTH & REGISTRASI ======================
// Di-load dari routes/web.php.

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorController;

Route::get('/', function () {
    return redirect('/login');
});

// ====================== AUTH ======================
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ====================== 2FA ======================
Route::get('/login/2fa', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
Route::post('/login/2fa', [TwoFactorController::class, 'verify'])->name('2fa.verify');

Route::middleware('auth')->prefix('keamanan/2fa')->name('2fa.')->group(function () {
    Route::get('/', [TwoFactorController::class, 'index'])->name('index');
    Route::post('/mulai', [TwoFactorController::class, 'mulai'])->name('mulai');
    Route::post('/aktifkan', [TwoFactorController::class, 'aktifkan'])->name('aktifkan');
    Route::post('/kode-cadangan', [TwoFactorController::class, 'kodeCadangan'])->name('cadangan');
    Route::post('/matikan', [TwoFactorController::class, 'matikan'])->name('matikan');
    Route::post('/reset/{user}', [TwoFactorController::class, 'reset'])->middleware('admin')->name('reset');
});

// ====================== TAMBAH USER / REGISTRASI (khusus admin) ======================
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.post');
});
