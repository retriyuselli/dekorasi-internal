<?php

use App\Http\Controllers\DecoraAccountController;
use App\Http\Controllers\DecoraDaftarController;
use App\Http\Controllers\DecoraHomeController;
use App\Http\Controllers\DecoraLoginController;
use App\Http\Controllers\DecoraProfileController;
use App\Http\Controllers\DecoraProjectController;
use App\Http\Controllers\DecoraQuotationController;
use App\Http\Controllers\DocumentPrintController;
use App\Models\Company;
use Illuminate\Support\Facades\Route;

Route::view('/', 'decora.landing')->name('decora.home');
Route::get('/masuk', [DecoraLoginController::class, 'create'])->name('decora.login');
Route::post('/masuk', [DecoraLoginController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('decora.login.store');
Route::post('/keluar', [DecoraLoginController::class, 'logout'])->name('decora.logout');
Route::view('/proyek', 'decora.portal.projects')->name('decora.portal.projects');
Route::view('/inventaris', 'decora.portal.inventory')->name('decora.portal.inventory');
Route::view('/produksi', 'decora.portal.production')->name('decora.portal.production');
Route::view('/alur-kerja', 'decora.portal.workflow')->name('decora.portal.workflow');
Route::get('/tentang', fn () => view('decora.portal.about', ['company' => Company::query()->first()]))
    ->name('decora.portal.about');
Route::get('/kontak', fn () => view('decora.portal.contact', ['company' => Company::query()->first()]))
    ->name('decora.portal.contact');

Route::get('/profil', [DecoraProfileController::class, 'show'])
    ->middleware('auth')
    ->name('decora.profil');
Route::middleware('auth')->group(function () {
    Route::get('/profil/edit', [DecoraAccountController::class, 'edit'])->name('decora.profil.edit');
    Route::put('/profil', [DecoraAccountController::class, 'update'])->name('decora.profil.update');
    Route::get('/daftar-proyek', [DecoraProjectController::class, 'index'])->name('decora.proyek.index');
    Route::get('/daftar-proyek/{project}', [DecoraProjectController::class, 'show'])->name('decora.proyek.show');
    Route::get('/penawaran', [DecoraQuotationController::class, 'index'])->name('decora.penawaran.index');
    Route::get('/prospek', [DecoraDaftarController::class, 'prospek'])->name('decora.prospek.index');
    Route::get('/produk', [DecoraDaftarController::class, 'produk'])->name('decora.produk.index');
    Route::get('/vendor', [DecoraDaftarController::class, 'vendor'])->name('decora.vendor.index');
    Route::get('/vendor/{vendor}', [DecoraDaftarController::class, 'vendorShow'])->name('decora.vendor.show');
    Route::get('/penawaran/{quotation}', [DecoraQuotationController::class, 'show'])->name('decora.penawaran.show');
    Route::post('/penawaran/{quotation}/status', [DecoraQuotationController::class, 'updateStatus'])->name('decora.penawaran.status');
});
Route::middleware('auth')->group(function () {
    Route::get('/modul/{module}', [DecoraHomeController::class, 'module'])->name('decora.module');
    Route::get('/gudang-inventaris', [DecoraHomeController::class, 'inventory'])->name('decora.inventory');
});

Route::middleware('auth')->group(function () {
    Route::get('/cetak/penawaran/{quotation}', [DocumentPrintController::class, 'quotation'])
        ->name('decora.print.quotation');
    Route::get('/cetak/invoice/{invoice}', [DocumentPrintController::class, 'invoice'])
        ->name('decora.print.invoice');
    Route::get('/cetak/produk/{product}/laba-rugi', [DocumentPrintController::class, 'productProfitLoss'])
        ->name('decora.print.product.profit-loss');
    Route::get('/cetak/proyek/{project}/laba-rugi', [DocumentPrintController::class, 'projectProfitLoss'])
        ->name('decora.print.project.profit-loss');
    Route::get('/cetak/proyek/{project}/invoice', [DocumentPrintController::class, 'projectInvoice'])
        ->name('decora.print.project.invoice');
    Route::get('/cetak/proyek/{project}/invoice/stream', [DocumentPrintController::class, 'projectInvoiceStream'])
        ->name('decora.print.project.invoice.stream');
    Route::get('/cetak/proyek/{project}/invoice/file', [DocumentPrintController::class, 'projectInvoiceFile'])
        ->name('decora.print.project.invoice.file');
});
