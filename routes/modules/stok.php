<?php

use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware('permission:route:stok')->group(function (): void {
    Route::get('/stok-batch', [StockController::class, 'index'])->name('stok.index');
    Route::get('/obat/{barang}/kartu-stok', [StockController::class, 'kartuStok'])->name('stok.kartu');
    Route::get('/stok/batch-kedaluwarsa', [StockController::class, 'expiredBatches'])->name('stok.expired');
});

Route::post('/batch/{batch}/keluarkan', [StockController::class, 'quarantine'])
    ->middleware('permission:stok:quarantine_ed')
    ->name('stok.quarantine');
