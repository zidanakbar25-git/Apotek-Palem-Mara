<?php

use App\Http\Controllers\DaftarBelanjaController;
use Illuminate\Support\Facades\Route;

Route::prefix('/daftar-belanja')
    ->middleware('permission:route:belanja')
    ->name('belanja.')
    ->group(function (): void {
        Route::get('/', [DaftarBelanjaController::class, 'index'])->name('index');
        Route::get('/export-pdf', [DaftarBelanjaController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export-excel', [DaftarBelanjaController::class, 'exportExcel'])->name('export.excel');

        Route::middleware('permission:belanja:manage')->group(function (): void {
            Route::put('/qty/{barang}', [DaftarBelanjaController::class, 'updateQty'])->name('qty.update');
            Route::put('/qty-bulk', [DaftarBelanjaController::class, 'bulkUpdateQty'])->name('qty.bulk');
        });
    });
