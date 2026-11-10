<?php

declare(strict_types=1);

use App\Modules\Desktop\Http\Controllers\Api\AuthController;
use App\Modules\Desktop\Http\Controllers\Api\SyncController;
use App\Modules\Desktop\Http\Middleware\EnsureDesktopDevice;
use Illuminate\Support\Facades\Route;

Route::prefix('desktop')->name('desktop.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::middleware(['auth:sanctum', 'role:doctor', 'doctor.access:prescriptions', EnsureDesktopDevice::class])->group(function (): void {
        Route::get('profile', [AuthController::class, 'profile'])->name('profile');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('bootstrap/{dataset}', [SyncController::class, 'bootstrap'])->name('bootstrap');
        Route::get('sync/pull', [SyncController::class, 'pull'])->name('sync.pull');
        Route::post('sync/push', [SyncController::class, 'push'])->name('sync.push');
        Route::post('sync/status', [SyncController::class, 'status'])->name('sync.status');
    });
});
