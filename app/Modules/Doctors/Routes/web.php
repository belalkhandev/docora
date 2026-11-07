<?php

declare(strict_types=1);

use App\Modules\Doctors\Http\Controllers\Web\AreaController;
use App\Modules\Doctors\Http\Controllers\Web\DoctorIndexController;
use App\Modules\Doctors\Http\Controllers\Web\DoctorProfileController;
use App\Modules\Doctors\Http\Controllers\Web\DoctorRegistrationController;
use App\Modules\Doctors\Http\Controllers\Web\SpecialtyController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('register', [DoctorRegistrationController::class, 'create'])->name('register');
        Route::post('register', [DoctorRegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
    });

    Route::get('doctors', DoctorIndexController::class)->name('doctors.index');
    Route::get('doctors/{doctor}', DoctorProfileController::class)->name('doctors.show');
    Route::get('specialties', [SpecialtyController::class, 'index'])->name('specialties.index');
    Route::get('specialties/{specialty}', [SpecialtyController::class, 'show'])->name('specialties.show');
    Route::get('specialties/{specialty}/{city}', [SpecialtyController::class, 'city'])->name('specialties.city');
    Route::get('areas/{city}/{area}', [AreaController::class, 'show'])->name('areas.show');
});
