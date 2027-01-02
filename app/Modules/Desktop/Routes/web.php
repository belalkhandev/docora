<?php

use App\Modules\Desktop\Http\Controllers\Web\ClinicDeviceController;
use App\Modules\Desktop\Http\Controllers\Web\DeviceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:organization', 'org', 'inertia'])->prefix('org')->name('org.')->group(function (): void {
    Route::middleware('org.can:staff.manage')->prefix('devices')->whereNumber('id')->name('devices.')->group(function (): void {
        Route::get('/', [ClinicDeviceController::class, 'index'])->name('index');
        Route::patch('{id}/bookings', [ClinicDeviceController::class, 'bookings'])->name('bookings');
        Route::delete('{id}', [ClinicDeviceController::class, 'destroy'])->name('destroy');
    });
});

Route::middleware(['auth', 'role:doctor', 'contacts.verified', 'inertia'])
    ->group(function (): void {
        Route::redirect('dashboard/devices', '/dashboard/settings/devices', 301);

        Route::prefix('dashboard/settings/devices')->name('dashboard.devices.')->group(function (): void {
            Route::get('/', [DeviceController::class, 'index'])->name('index');
            Route::delete('{id}', [DeviceController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });
    });
