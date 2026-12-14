<?php

use App\Http\Controllers\PenerimaanController;
use Illuminate\Support\Facades\Route;

Route::prefix('/barang-masuk')
    ->name('penerimaan.')
    ->middleware('permission:route:penerimaan')
    ->group(function (): void {
        Route::get('/', [PenerimaanController::class, 'index'])->name('index');

        Route::middleware('permission:penerimaan:input')->group(function (): void {
            Route::get('/create', [PenerimaanController::class, 'create'])->name('create');
            Route::post('/', [PenerimaanController::class, 'store'])->name('store');
            Route::post('/preview', [PenerimaanController::class, 'preview'])->name('preview');
        });

        Route::get('/{id}', [PenerimaanController::class, 'show'])
            ->whereNumber('id')
            ->name('show');
    });
