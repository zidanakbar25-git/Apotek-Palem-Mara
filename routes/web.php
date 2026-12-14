<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangMasterController;
use App\Http\Controllers\HargaBarangController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\ModulePageController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PenerimaanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('home');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

Route::prefix('s/{slot}')
    ->where(['slot' => '[A-Za-z0-9_-]{6,32}'])
    ->middleware(['auth', 'idle.timeout'])
    ->group(function (): void {
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
        Route::put('/password/change', [AuthenticatedSessionController::class, 'updatePassword'])->name('password.change');

        // Operasional & Penjualan
        Route::get('/dashboard', [ModulePageController::class, 'dashboard'])
            ->middleware('permission:route:dashboard')
            ->name('dashboard');

        Route::get('/kasir', [ModulePageController::class, 'show'])
            ->defaults('module', 'kasir')
            ->middleware('permission:route:kasir')
            ->name('kasir.index');

        Route::get('/riwayat-transaksi', [ModulePageController::class, 'show'])
            ->defaults('module', 'riwayat')
            ->middleware('permission:route:riwayat')
            ->name('riwayat.index');

        Route::get('/cek-ketersediaan', [ModulePageController::class, 'show'])
            ->defaults('module', 'ketersediaan')
            ->middleware('permission:route:ketersediaan')
            ->name('ketersediaan.index');

        // Inventaris & Barang Masuk — Data Obat & Master (Katalog, Supplier, Satuan, Kategori & Margin)
        Route::get('/data-obat', [BarangMasterController::class, 'index'])
            ->middleware('permission:route:barang')
            ->name('barang.index');

        Route::middleware('permission:barang:crud')->group(function (): void {
            Route::get('/data-obat/create', [BarangController::class, 'create'])->name('barang.create');
            Route::post('/data-obat', [BarangController::class, 'store'])->name('barang.store');
            Route::post('/data-obat/supplier', [SupplierController::class, 'store'])->name('barang.supplier.store');
            Route::put('/data-obat/supplier/{supplier}', [SupplierController::class, 'update'])->name('barang.supplier.update');
            Route::post('/data-obat/satuan', [BarangMasterController::class, 'storeSatuan'])->name('barang.satuan.store');
        });

        Route::middleware('permission:barang:category_edit')->group(function (): void {
            Route::post('/data-obat/kategori', [KategoriController::class, 'store'])->name('barang.kategori.store');
            Route::put('/data-obat/kategori/{kategori}', [KategoriController::class, 'update'])->name('barang.kategori.update');
        });

        // Modul Perhitungan Harga & Catatan Perubahan Harga (per Barang)
        Route::prefix('/data-obat/{barang}/harga')
            ->middleware('permission:barang:price')
            ->name('barang.harga.')
            ->group(function (): void {
                Route::get('/', [HargaBarangController::class, 'show'])->name('show');
                Route::post('/hitung', [HargaBarangController::class, 'calculate'])->name('calculate');
                Route::put('/', [HargaBarangController::class, 'update'])->name('update');
            });

        Route::middleware('permission:barang:crud')->group(function (): void {
            Route::get('/data-obat/{barang}/edit', [BarangController::class, 'edit'])->name('barang.edit');
            Route::match(['put', 'patch'], '/data-obat/{barang}', [BarangController::class, 'update'])->name('barang.update');
            Route::delete('/data-obat/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');
        });

        Route::prefix('/barang-masuk')
        ->name('penerimaan.')
        ->middleware('permission:route:penerimaan')
        ->group(function (): void {
            Route::get('/', [PenerimaanController::class, 'index'])
                ->name('index');

            Route::get('/create', [PenerimaanController::class, 'create'])
                ->middleware('permission:barang:crud')
                ->name('create');

            Route::post('/', [PenerimaanController::class, 'store'])
                ->middleware('permission:barang:crud')
                ->name('store');

            Route::get('/{id}', [PenerimaanController::class, 'show'])
                ->name('show');
            
            Route::post('/preview', [PenerimaanController::class, 'preview'])
                ->middleware('permission:barang:crud')
                ->name('preview');
            
            Route::get('/barang-masuk', [ModulePageController::class, 'show'])
                ->defaults('module', 'penerimaan')
                ->middleware('permission:route:penerimaan')
                ->name('penerimaan.index');
        });

        require __DIR__.'/modules/stok.php';

        Route::get('/daftar-belanja', [ModulePageController::class, 'show'])
            ->defaults('module', 'belanja')
            ->middleware('permission:route:belanja')
            ->name('belanja.index');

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

        Route::get('/konsinyasi', [ModulePageController::class, 'show'])
            ->defaults('module', 'konsinyasi')
            ->middleware('permission:route:konsinyasi')
            ->name('konsinyasi.index');

        Route::get('/impor-excel', [ModulePageController::class, 'show'])
            ->defaults('module', 'impor')
            ->middleware('permission:route:impor')
            ->name('impor.index');

        // Laporan & Keuangan
        Route::get('/laporan', [ModulePageController::class, 'show'])
            ->defaults('module', 'laporan')
            ->middleware('permission:route:laporan')
            ->name('laporan.index');

        Route::get('/pengeluaran-kas', [ModulePageController::class, 'show'])
            ->defaults('module', 'keuangan')
            ->middleware('permission:route:keuangan')
            ->name('keuangan.index');

        // Administrasi & Pengawasan
        require __DIR__.'/modules/akun.php';
        require __DIR__.'/modules/audit.php';
    });
