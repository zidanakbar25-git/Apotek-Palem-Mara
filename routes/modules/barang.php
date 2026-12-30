<?php

use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangMasterController;
use App\Http\Controllers\HargaBarangController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// Inventaris & Barang Masuk — Data Obat & Master (Katalog Card/Tabel, Detail Obat, Foto Lokal, Supplier, Satuan, Kategori & Margin)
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
    Route::patch('/data-obat/{barang}/toggle-status', [BarangController::class, 'toggleStatus'])->name('barang.toggle-status');
    Route::post('/data-obat/{barang}/foto', [BarangController::class, 'uploadFoto'])->name('barang.foto.upload');
    Route::delete('/data-obat/{barang}/foto', [BarangController::class, 'deleteFoto'])->name('barang.foto.delete');
    Route::delete('/data-obat/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');
});

Route::get('/data-obat/{barang}', [BarangController::class, 'show'])
    ->middleware('permission:route:barang')
    ->name('barang.show');
