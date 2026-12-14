<?php

use App\Http\Controllers\StockOpnameController;
use Illuminate\Support\Facades\Route;

Route::prefix('/stock-opname')
    ->middleware('permission:route:opname')
    ->name('opname.')
    ->group(function (): void {
        Route::get('/', [StockOpnameController::class, 'index'])->name('index');
        Route::get('/{stockOpname}/export-excel', [StockOpnameController::class, 'exportExcel'])->name('export');

        Route::middleware('permission:opname:draft')->group(function (): void {
            Route::post('/', [StockOpnameController::class, 'store'])->name('store');
            Route::put('/{stockOpname}/draf', [StockOpnameController::class, 'saveDraft'])->name('draft.save');
        });

        Route::post('/{stockOpname}/konfirmasi', [StockOpnameController::class, 'confirm'])
            ->middleware('permission:opname:final')
            ->name('confirm');
    });
