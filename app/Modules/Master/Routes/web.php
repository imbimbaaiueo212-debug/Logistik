<?php

// ====================== MASTER DATA (user, produk, supplier, kategori, gudang, unit kemitraan, stokis) ======================
// Di-load oleh MasterServiceProvider (grup middleware "web").

use Illuminate\Support\Facades\Route;
use App\Modules\Master\Http\Controllers\CategoryController;
use App\Modules\Master\Http\Controllers\DatabaseUserController;
use App\Modules\Master\Http\Controllers\ItemController;
use App\Modules\Master\Http\Controllers\ProductController;
use App\Modules\Master\Http\Controllers\StokisMitraController;
use App\Modules\Master\Http\Controllers\StokisPasifController;
use App\Modules\Master\Http\Controllers\SupplierController;
use App\Modules\Master\Http\Controllers\SupplierProductController;
use App\Modules\Master\Http\Controllers\UnitKemitraanController;
use App\Modules\Master\Http\Controllers\UnitKemitraanUserExportController;
use App\Modules\Master\Http\Controllers\UserController;
use App\Modules\Master\Http\Controllers\UserExportController;
use App\Modules\Master\Http\Controllers\WarehouseController;
use App\Modules\Master\Http\Controllers\SupplierDetailController;

// ====================== USERS ======================
Route::resource('users', UserController::class);
Route::get('/users/{id}/reset-password', [UserController::class, 'resetForm'])->name('users.reset.form');
Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset');
Route::get('/users/{id}/access', [UserController::class, 'accessForm'])->name('users.access');
Route::put('/users/{id}/access', [UserController::class, 'updateAccess'])->name('users.access.update');

// ====================== SUPPLIERS ======================
Route::resource('suppliers', SupplierController::class);

// ====================== ITEM (data produk tanpa harga; sumber Master Produk/Rekap) ======================
Route::get('/items/export', [ItemController::class, 'export'])->name('items.export');
Route::post('/items/import', [ItemController::class, 'import'])->name('items.import');
Route::resource('items', ItemController::class)->except(['show']);

// ====================== PRODUCTS ======================
// Master Produk = REKAP (hanya lihat + export). Data diubah di menu Item, harga lewat Penyesuaian Harga.
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/export', [ProductController::class, 'export'])->name('products.export');

// ====================== CATEGORIES ======================
Route::resource('categories', CategoryController::class);

Route::get('/supplier-detail', [SupplierDetailController::class, 'index'])->name('supplier-detail.index');
Route::post('/supplier-detail', [SupplierDetailController::class, 'store'])->name('supplier-detail.store');
Route::put('/supplier-detail/{id}', [SupplierDetailController::class, 'update'])->name('supplier-detail.update');
Route::delete('/supplier-detail/{id}', [SupplierDetailController::class, 'destroy'])->name('supplier-detail.destroy');

// ====================== SUPPLIER PRODUCT ======================
Route::get('/supplier-product', [SupplierProductController::class, 'index'])->name('supplier-product.index');
Route::post('/supplier-product', [SupplierProductController::class, 'store'])->name('supplier-product.store');
Route::post('/supplier-product/dari-penerimaan', [SupplierProductController::class, 'dariPenerimaan'])->name('supplier-product.dari-penerimaan');
Route::get('/supplier-product/{supplierId}/{productId}/edit', [SupplierProductController::class, 'edit'])->name('supplier-product.edit');
Route::put('/supplier-product/{supplierId}/{productId}', [SupplierProductController::class, 'update'])->name('supplier-product.update');
Route::delete('/supplier-product/{supplierId}/{productId}', [SupplierProductController::class, 'destroy'])->name('supplier-product.destroy');

// ====================== WAREHOUSE ======================
Route::resource('warehouses', WarehouseController::class);

//=========user kemitraan
Route::resource('unit-kemitraan', UnitKemitraanController::class);

Route::get('/unit-kemitraan/import', [UnitKemitraanController::class, 'importForm'])
     ->name('unit-kemitraan.import');

Route::post('/unit-kemitraan/import', [UnitKemitraanController::class, 'import'])
     ->name('unit-kemitraan.import.store');   // tetap pakai .import.store biar form tidak berubah
     Route::get('/unit-kemitraan/fix-status', [App\Modules\Master\Http\Controllers\UnitKemitraanController::class, 'fixStatusPengelolaan'])
     ->name('unit-kemitraan.fix-status');

//============= untuk user export bimba shop
// Import User biMBA Shop
Route::get('/user-export', [UserExportController::class, 'index'])->name('user.export');
Route::post('/user-export/import', [UserExportController::class, 'import'])->name('user-export.import');

// Optional: Delete (jika kamu pakai)
Route::delete('/user-export/{id}', [UserExportController::class, 'destroy'])->name('user-export.destroy');

Route::get('/user-export/{id}/edit', [UserExportController::class, 'edit'])->name('user-export.edit');
Route::put('/user-export/{id}', [UserExportController::class, 'update'])->name('user-export.update');

//stokis apps
// Stokis Mitra
// Stokis Aktif
Route::prefix('stokis-mitra')->name('stokis.')->group(function () {
    Route::get('/', [StokisMitraController::class, 'index'])->name('index');
    Route::get('/{id}/edit', [StokisMitraController::class, 'edit'])->name('edit');
    Route::put('/{id}', [StokisMitraController::class, 'update'])->name('update');
    Route::delete('/{id}', [StokisMitraController::class, 'destroy'])->name('destroy');
    Route::post('/import', [StokisMitraController::class, 'import'])->name('import');
    Route::post('/{id}/pasifkan', [StokisMitraController::class, 'pasifkan'])->name('pasifkan'); // baru
});

// Stokis Pasif (baru)
Route::prefix('stokis-pasif')->name('stokis-pasif.')->group(function () {
    Route::get('/', [StokisPasifController::class, 'index'])->name('index');
    Route::get('/create', [StokisPasifController::class, 'create'])->name('create');
    Route::post('/', [StokisPasifController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [StokisPasifController::class, 'edit'])->name('edit');
    Route::put('/{id}', [StokisPasifController::class, 'update'])->name('update');
    Route::post('/{id}/aktifkan', [StokisPasifController::class, 'aktifkan'])->name('aktifkan');
    Route::delete('/{id}', [StokisPasifController::class, 'destroy'])->name('destroy');
});

Route::resource('unit-kemitraan-user', UnitKemitraanUserExportController::class);
Route::post('unit-kemitraan-user/import-unit', [UnitKemitraanUserExportController::class, 'importUnit'])->name('unit-kemitraan-user.import-unit');
Route::post('unit-kemitraan-user/import-user', [UnitKemitraanUserExportController::class, 'importUserExport'])->name('unit-kemitraan-user.import-user');

Route::post('/unit-kemitraan-user/generate-match', [UnitKemitraanUserExportController::class, 'generateMatch'])
     ->name('unit-kemitraan-user.generate-match');


     //menu untuk index ada di dalam sini
     // ====================== DATABASE USER HUB ======================
Route::prefix('database-user')
    ->name('database-user.')
    ->middleware('auth')
    ->group(function () {

        Route::get('/', [App\Modules\Master\Http\Controllers\DatabaseUserController::class, 'index'])
             ->name('index');
    });
         Route::get('/ops2', [DatabaseUserController::class, 'ops2'])->name('ops2.index');


// ====================== PENYESUAIAN HARGA (import PDF percetakan -> harga jual otomatis -> ACC -> publikasi ke Master Product) ======================
Route::prefix('penyesuaian-harga')
    ->name('penyesuaian-harga.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        $c = \App\Modules\Master\Http\Controllers\PenyesuaianHargaController::class;

        Route::get('/', [$c, 'index'])->name('index');
        Route::get('/import-baru', [$c, 'create'])->name('create');
        Route::get('/input-manual', [$c, 'manual'])->name('manual');
        Route::post('/input-manual', [$c, 'simpanManual'])->name('manual.simpan');
        Route::get('/unduh-pdf', [$c, 'pdf'])->name('pdf');
        Route::get('/histori-rumus', [$c, 'historiRumus'])->name('histori-rumus');
        Route::get('/rekap', [$c, 'rekap'])->name('rekap');
        Route::get('/rekap/export', [$c, 'rekapExport'])->name('rekap.export');
        Route::get('/{id}', [$c, 'show'])->whereNumber('id')->name('show');
        Route::post('/import', [$c, 'import'])->name('import');
        Route::post('/{id}/setujui', [$c, 'setujui'])->whereNumber('id')->name('setujui');
        Route::post('/{id}/ubah-info', [$c, 'ubahInfo'])->whereNumber('id')->name('ubah-info');
        Route::post('/{id}/hapus', [$c, 'hapus'])->whereNumber('id')->name('hapus');
        Route::post('/{id}/tolak', [$c, 'tolak'])->whereNumber('id')->name('tolak');
        Route::post('/{id}/hitung-persen', [$c, 'hitungPersen'])->whereNumber('id')->name('hitung-persen');
        Route::post('/{id}/kembalikan-persen', [$c, 'kembalikanPersen'])->whereNumber('id')->name('kembalikan-persen');
        Route::post('/{id}/bukti-acc', [$c, 'buktiAcc'])->whereNumber('id')->name('bukti-acc');
        Route::post('/{id}/lampiran', [$c, 'tambahLampiran'])->whereNumber('id')->name('lampiran');
        Route::post('/{id}/berkas/{fileId}/hapus', [$c, 'hapusLampiran'])->whereNumber(['id', 'fileId'])->name('lampiran-hapus');
        Route::get('/{id}/berkas/{fileId}', [$c, 'berkas'])->whereNumber(['id', 'fileId'])->name('berkas');
    });


// Penyesuaian Harga JUAL: hanya melihat perubahan harga jual (ikut berubah otomatis saat harga beli di-ACC)
Route::prefix('penyesuaian-harga-jual')
    ->name('penyesuaian-harga-jual.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        $c = \App\Modules\Master\Http\Controllers\PenyesuaianHargaController::class;

        Route::get('/', [$c, 'indexJual'])->name('index');
        Route::get('/unduh-pdf', [$c, 'pdfJual'])->name('pdf');
        Route::post('/{id}/pengali', [$c, 'simpanPengali'])->whereNumber('id')->name('pengali');
        Route::post('/{id}/harga-manual', [$c, 'simpanHargaManual'])->whereNumber('id')->name('harga-manual');
        Route::get('/{id}/edit/{baris}', [$c, 'editJual'])->whereNumber(['id', 'baris'])->name('edit');
        Route::post('/{id}/role/{baris}', [$c, 'simpanRole'])->whereNumber(['id', 'baris'])->name('role');
        Route::post('/{id}/setujui', [$c, 'setujuiJual'])->whereNumber('id')->name('setujui');
        Route::post('/{id}/tolak', [$c, 'tolak'])->whereNumber('id')->name('tolak');
        Route::get('/{id}', [$c, 'showJual'])->whereNumber('id')->name('show');
    });
