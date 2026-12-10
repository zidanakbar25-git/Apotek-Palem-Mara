<?php

use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('permission:route:akun')->group(function (): void {
    Route::get('/kelola-akun', [UserManagementController::class, 'index'])->name('akun.index');
    Route::post('/kelola-akun', [UserManagementController::class, 'store'])->name('akun.store');
    Route::put('/kelola-akun/{user}', [UserManagementController::class, 'update'])->name('akun.update');
    Route::patch('/kelola-akun/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('akun.toggle-status');
    Route::put('/kelola-akun/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('akun.reset-password');
});
