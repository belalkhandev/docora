<?php

declare(strict_types=1);

use App\Modules\Chambers\Http\Controllers\Api\V1\DoctorChamberController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:doctor'])->prefix('doctor/chambers')->name('doctor.chambers.')->group(function (): void {
    Route::get('/', [DoctorChamberController::class, 'index'])->name('index');
    Route::post('/', [DoctorChamberController::class, 'store'])->name('store');
    Route::get('{id}', [DoctorChamberController::class, 'show'])->whereNumber('id')->name('show');
    Route::put('{id}', [DoctorChamberController::class, 'update'])->whereNumber('id')->name('update');
    Route::patch('{id}/active', [DoctorChamberController::class, 'active'])->whereNumber('id')->name('active');
    Route::delete('{id}', [DoctorChamberController::class, 'destroy'])->whereNumber('id')->name('destroy');
});
