<?php

// ====================== PENGADAAN (Purchase Order, Goods Receipt, Quotation) ======================
// Di-load oleh PengadaanServiceProvider (grup middleware "web").

use Illuminate\Support\Facades\Route;
use App\Modules\Pengadaan\Http\Controllers\GoodsReceiptController;
use App\Modules\Pengadaan\Http\Controllers\PurchaseOrderController;
use App\Modules\Pengadaan\Http\Controllers\QuotationController;
use App\Modules\Pengadaan\Http\Controllers\PenerimaanBarangController;

// ====================== PURCHASE ORDER ======================
Route::prefix('po')->name('po.')->group(function () {
    Route::get('/', [PurchaseOrderController::class, 'index'])->name('index');
    Route::get('/create', [PurchaseOrderController::class, 'create'])->name('create');
    Route::post('/', [PurchaseOrderController::class, 'store'])->name('store')->middleware('throttle:30,1');
    Route::post('/ambil-pr', [PurchaseOrderController::class, 'ambilPr'])->name('ambil-pr')->middleware(['auth', 'throttle:10,1']);
    Route::get('/{po}/edit', [PurchaseOrderController::class, 'edit'])->name('edit');
    Route::put('/{po}', [PurchaseOrderController::class, 'update'])->name('update');
    Route::delete('/{po}', [PurchaseOrderController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/pdf', [\App\Modules\Pengadaan\Http\Controllers\PurchaseOrderController::class, 'pdf'])->name('pdf');
Route::get('/{id}/excel', [\App\Modules\Pengadaan\Http\Controllers\PurchaseOrderController::class, 'excel'])->name('excel');

    Route::post('/{id}/no-quot', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'simpanNoQuot'])->name('no-quot');
    Route::post('/{id}/tautkan', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'tautkan'])->name('tautkan');
    Route::post('/{id}/tautkan-otomatis', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'tautkanOtomatis'])->name('tautkan-otomatis');
    Route::post('/{id}/lepas/{penerimaan}', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'lepas'])->name('lepas');
    Route::post('/item/{item}/tutup', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'tutup'])->name('tutup');
    Route::post('/item/{item}/buka', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'buka'])->name('buka');
    Route::post('/pengajuan/{id}/setuju', [\App\Modules\Pengadaan\Http\Controllers\PoTerimaController::class, 'setuju'])->name('pengajuan.setuju');
    Route::post('/pengajuan/{id}/tolak', [\App\Modules\Pengadaan\Http\Controllers\PoTerimaController::class, 'tolak'])->name('pengajuan.tolak');
    Route::post('/pengajuan/{id}/buat', [\App\Modules\Pengadaan\Http\Controllers\PoTerimaController::class, 'buat'])->name('pengajuan.buat');
    Route::post('/pengajuan/{id}/hapus', [\App\Modules\Pengadaan\Http\Controllers\PoTerimaController::class, 'hapus'])->name('pengajuan.hapus');
    Route::post('/item/{item}/putuskan', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'putuskan'])->name('putuskan');
    Route::post('/item/{item}/catat', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'catat'])->name('catat');
    Route::post('/kelebihan/{kelebihan}/tagihan', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'tagihan'])->name('tagihan');
    Route::post('/kelebihan/{kelebihan}/batal', [\App\Modules\Pengadaan\Http\Controllers\PoPenerimaanController::class, 'batalPutusan'])->name('batal-putusan');
    Route::get('/{id}', [PurchaseOrderController::class, 'show'])->name('show');
});

// ====================== GOODS RECEIPT ======================
Route::prefix('gr')->name('gr.')->middleware('auth')->group(function () {
    Route::get('/', [GoodsReceiptController::class, 'index'])->name('index');
    Route::get('/create', [GoodsReceiptController::class, 'create'])->name('create');
    Route::get('/po/{id}', [GoodsReceiptController::class, 'getPO']);
    Route::post('/store', [GoodsReceiptController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [GoodsReceiptController::class, 'edit'])->name('edit');
    Route::put('/{id}', [GoodsReceiptController::class, 'update'])->name('update');
    Route::delete('/{id}', [GoodsReceiptController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/qc', [GoodsReceiptController::class, 'qcPage'])->name('qc.page');
    Route::post('/qc/{id}', [GoodsReceiptController::class, 'qc'])->name('qc');
});

Route::resource('quotation', QuotationController::class)->except(['edit', 'update']);
Route::post('quotation/{id}/convert/{supplier}', [QuotationController::class, 'convertToPO'])->name('quotation.convert.po');
Route::post('/quotation/{id}/approve', [QuotationController::class, 'approve'])->name('quotation.approve');
Route::post('/quotation/{id}/reject', [QuotationController::class, 'reject'])->name('quotation.reject');
Route::post('/quotation/{id}/send', [QuotationController::class, 'send'])->name('quotation.send');
Route::get('quotation/{id}/edit', [QuotationController::class, 'edit'])->name('quotation.edit');
Route::put('quotation/{id}', [QuotationController::class, 'update'])->name('quotation.update');

Route::get('quotation-respon/{id}/{aksi}', [QuotationController::class, 'responForm'])
    ->whereNumber('id')->where('aksi', 'approve|reject')->name('quotation.respon');

Route::post('quotation-respon/{id}/{aksi}', [QuotationController::class, 'responSimpan'])
    ->whereNumber('id')->where('aksi', 'approve|reject')->name('quotation.respon.simpan');
    Route::get('quotation/{id}/pdf', [QuotationController::class, 'pdf'])->name('quotation.pdf');
Route::get('quotation/{id}/excel', [QuotationController::class, 'excel'])->name('quotation.excel');


// ====================== PENERIMAAN BARANG (import Excel MBA + Majalah) & REKAP SALDO PER BULAN ======================
Route::prefix('penerimaan-barang')->name('penerimaan-barang.')->middleware('auth')->group(function () {
    Route::get('/tahun', [PenerimaanBarangController::class, 'wadah'])->name('tahun');
    Route::get('/daftar', [PenerimaanBarangController::class, 'daftarRekap'])->name('daftar');
    Route::post('/simpan', [PenerimaanBarangController::class, 'simpanRekap'])->name('simpan');
    Route::get('/arsip/{id}', [PenerimaanBarangController::class, 'arsip'])->whereNumber('id')->name('arsip');
    Route::post('/arsip/{id}/hapus', [PenerimaanBarangController::class, 'arsipHapus'])->whereNumber('id')->name('arsip.hapus');
    Route::get('/', [PenerimaanBarangController::class, 'index'])->name('index');
    Route::post('/import', [PenerimaanBarangController::class, 'import'])->name('import');
    Route::get('/rekap', [PenerimaanBarangController::class, 'rekap'])->name('rekap');
    Route::get('/rekap/pdf', [PenerimaanBarangController::class, 'rekapPdf'])->name('rekap.pdf');
    Route::get('/rekap/pdf-majalah', [PenerimaanBarangController::class, 'rekapPdf'])->name('rekap.pdf-majalah');
    Route::get('/rekap/excel', [PenerimaanBarangController::class, 'rekapExcel'])->name('rekap.excel');
    Route::get('/tambah', [PenerimaanBarangController::class, 'tambah'])->name('tambah');
    route::post('/tambah', [PenerimaanBarangController::class, 'store'])->name('store');
    Route::get('/dari-po', [\App\Modules\Pengadaan\Http\Controllers\PoTerimaController::class, 'form'])->name('dari-po');
    Route::post('/dari-po', [\App\Modules\Pengadaan\Http\Controllers\PoTerimaController::class, 'simpan'])->name('dari-po.simpan');
    Route::get('/{id}/edit', [PenerimaanBarangController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::post('/{id}/ubah', [PenerimaanBarangController::class, 'update'])->whereNumber('id')->name('update');
    Route::post('/{id}/hapus', [PenerimaanBarangController::class, 'hapus'])->whereNumber('id')->name('hapus');
});
