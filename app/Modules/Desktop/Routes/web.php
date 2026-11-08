<?php

declare(strict_types=1);

use App\Modules\Desktop\Http\Controllers\Web\DeviceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:doctor', 'contacts.verified', 'inertia'])
    ->prefix('dashboard/devices')
    ->name('dashboard.devices.')
    ->group(function (): void {
        Route::get('/', [DeviceController::class, 'index'])->name('index');
        Route::delete('{id}', [DeviceController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });
