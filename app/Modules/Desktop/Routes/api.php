<?php

use App\Modules\Desktop\Http\Controllers\Api\AuthController;
use App\Modules\Desktop\Http\Controllers\Api\ClinicSyncController;
use App\Modules\Desktop\Http\Controllers\Api\SyncController;
use App\Modules\Desktop\Http\Middleware\EnsureDesktopDevice;
use Illuminate\Support\Facades\Route;

Route::prefix('desktop')->name('desktop.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::post('devices', [AuthController::class, 'register'])
        ->middleware(['auth:sanctum', 'role:doctor,assistant', 'doctor.access:prescriptions', 'throttle:10,1'])->name('devices.store');

    Route::get('devices/{uid}', [AuthController::class, 'removed'])->whereUuid('uid')->middleware('throttle:30,1')->name('devices.removed');

    // Work done before a subscription ended can still be sent, so these two check access themselves.
    Route::middleware(['auth:sanctum', 'role:doctor,assistant', EnsureDesktopDevice::class])->group(function (): void {
        Route::post('sync/push', [SyncController::class, 'push'])->name('sync.push');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });

    Route::middleware(['auth:sanctum', 'role:doctor,assistant', 'doctor.access:prescriptions', EnsureDesktopDevice::class])->group(function (): void {
        Route::get('profile', [AuthController::class, 'profile'])->name('profile');
        Route::get('bootstrap/{dataset}', [SyncController::class, 'bootstrap'])->name('bootstrap');
        Route::get('sync/patients', [SyncController::class, 'patients'])->name('sync.patients');
        Route::get('sync/pull', [SyncController::class, 'pull'])->name('sync.pull');
        Route::post('sync/status', [SyncController::class, 'status'])->name('sync.status');
    });

    Route::prefix('clinic')->middleware(['auth:sanctum', 'role:organization'])->name('clinic.')->group(function (): void {
        Route::post('devices', [ClinicSyncController::class, 'register'])->middleware(['org', 'throttle:10,1'])->name('devices.store');

        Route::middleware(EnsureDesktopDevice::class)->group(function (): void {
            Route::get('profile', [ClinicSyncController::class, 'profile'])->name('profile');
            Route::get('sync/pull', [ClinicSyncController::class, 'pull'])->name('sync.pull');
            Route::post('sync/push', [ClinicSyncController::class, 'push'])->name('sync.push');
            Route::post('sync/status', [ClinicSyncController::class, 'status'])->name('sync.status');
            Route::post('logout', [ClinicSyncController::class, 'logout'])->name('logout');
        });
    });
});
