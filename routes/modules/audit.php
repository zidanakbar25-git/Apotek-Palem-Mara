<?php

use App\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

Route::middleware('permission:route:audit')->group(function (): void {
    Route::get('/riwayat-perubahan', [AuditLogController::class, 'index'])->name('audit.index');
});
