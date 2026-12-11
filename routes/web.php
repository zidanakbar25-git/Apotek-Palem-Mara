<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\HargaBarangController;
use App\Http\Controllers\ModulePageController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        /** @var User $user */
        $user = Auth::user();

        return redirect()->route($user->defaultRouteName());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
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

    // Inventaris & Barang Masuk
    Route::get('/data-obat', [ModulePageController::class, 'show'])
        ->defaults('module', 'barang')
        ->middleware('permission:route:barang')
        ->name('barang.index');

    // Modul Perhitungan Harga & Catatan Perubahan Harga (per Barang)
    Route::prefix('/data-obat/{barang}/harga')
        ->middleware('permission:barang:price')
        ->name('barang.harga.')
        ->group(function (): void {
            Route::get('/', [HargaBarangController::class, 'show'])->name('show');
            Route::post('/hitung', [HargaBarangController::class, 'calculate'])->name('calculate');
            Route::put('/', [HargaBarangController::class, 'update'])->name('update');
        });

    Route::get('/barang-masuk', [ModulePageController::class, 'show'])
        ->defaults('module', 'penerimaan')
        ->middleware('permission:route:penerimaan')
        ->name('penerimaan.index');

    Route::get('/stok-batch', [ModulePageController::class, 'show'])
        ->defaults('module', 'stok')
        ->middleware('permission:route:stok')
        ->name('stok.index');

    Route::get('/daftar-belanja', [ModulePageController::class, 'show'])
        ->defaults('module', 'belanja')
        ->middleware('permission:route:belanja')
        ->name('belanja.index');

    Route::get('/stock-opname', [ModulePageController::class, 'show'])
        ->defaults('module', 'opname')
        ->middleware('permission:route:opname')
        ->name('opname.index');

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
    Route::get('/kelola-akun', [ModulePageController::class, 'show'])
        ->defaults('module', 'akun')
        ->middleware('permission:route:akun')
        ->name('akun.index');

    Route::get('/riwayat-perubahan', [ModulePageController::class, 'show'])
        ->defaults('module', 'audit')
        ->middleware('permission:route:audit')
        ->name('audit.index');
});
