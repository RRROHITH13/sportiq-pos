<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SaleController;

Route::get('/', fn() => redirect()->route('pos.index'));

Route::middleware('auth')->group(function () {

    // ── POS ───────────────────────────────────────────────────────────────
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get ('/',                  [PosController::class, 'index'])->name('index');
        Route::get ('/cart',              [PosController::class, 'getCartJson'])->name('cart');
        Route::post('/add-by-barcode',    [PosController::class, 'addByBarcode'])->name('addByBarcode');
        Route::post('/search-products',   [PosController::class, 'searchProducts'])->name('searchProducts');
        Route::post('/update-cart',       [PosController::class, 'updateCart'])->name('updateCart');
        Route::post('/remove-from-cart',  [PosController::class, 'removeFromCart'])->name('removeFromCart');
        Route::post('/complete',          [PosController::class, 'completeSale'])->name('complete');
    });

    // ── Products ──────────────────────────────────────────────────────────
    Route::resource('products', ProductController::class);
    Route::get ('/products-pdf-report',
        [ProductController::class, 'pdfReport'])->name('products.pdf-report');
    Route::get ('/products/{product}/label-print',
        [ProductController::class, 'labelPrintView'])->name('products.label-print');
    Route::post('/products/{product}/print-label',
        [ProductController::class, 'printLabel'])->name('products.print-label');

    // ── Categories ────────────────────────────────────────────────────────
    Route::resource('categories', CategoryController::class)->except(['show']);

    // ── Settings ──────────────────────────────────────────────────────────
    Route::get ('/settings',                 [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings',                 [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/set-roll',        [SettingsController::class, 'setRoll'])->name('settings.set-roll');
    Route::get ('/settings/test-printer',    [SettingsController::class, 'testPrinter'])->name('settings.test-printer');
    Route::get ('/settings/printer-status',  [SettingsController::class, 'printerStatus'])->name('settings.printer-status');
    Route::get ('/settings/test-label',      [SettingsController::class, 'testLabel'])->name('settings.test-label');
    Route::post('/settings/logo',            [SettingsController::class, 'uploadLogo'])->name('settings.logo.upload');
    Route::delete('/settings/logo',          [SettingsController::class, 'removeLogo'])->name('settings.logo.remove');
    Route::post('/settings/logo-toggle',     [SettingsController::class, 'toggleLogo'])->name('settings.logo.toggle');

    // ── Sales ─────────────────────────────────────────────────────────────
    Route::get ('/sales',                          [SaleController::class, 'index'])->name('sales.index');
    Route::get ('/sales-pdf-report',               [SaleController::class, 'pdfReport'])->name('sales.pdf-report');
    Route::get ('/sales/{sale}',                   [SaleController::class, 'show'])->name('sales.show');
    Route::post('/sales/{sale}/print-receipt-raw', [SaleController::class, 'printReceiptRaw'])->name('sales.print-receipt-raw');
    Route::post('/sales/{sale}/reprint',           [SaleController::class, 'reprint'])->name('sales.reprint');

    // ── Profile ───────────────────────────────────────────────────────────
    Route::get   ('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch ('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── Barcode image ─────────────────────────────────────────────────────
    Route::get('/barcode/{code}', function ($code) {
        $gen   = new \Picqer\Barcode\BarcodeGeneratorPNG();
        $image = $gen->getBarcode($code, $gen::TYPE_CODE_128);
        return response($image, 200)->header('Content-Type', 'image/png');
    })->name('barcode');
});

require __DIR__ . '/auth.php';
