<?php

use App\Modules\Appointments\Http\Controllers\Api\V1\BookingController;
use App\Modules\Catalog\Http\Controllers\Api\V1\CatalogController;
use App\Modules\Doctors\Http\Controllers\Api\V1\DoctorController;
use App\Modules\Portal\Http\Controllers\Api\V1\PatientAuthController;
use App\Modules\Portal\Http\Controllers\Api\V1\PatientController;
use App\Modules\Portal\Http\Controllers\Api\V1\PatientDeviceController;
use App\Modules\Portal\Http\Middleware\EnsurePatientToken;
use Illuminate\Support\Facades\Route;

Route::prefix('patient')->name('patient.')->group(function (): void {
    Route::post('code', [PatientAuthController::class, 'send'])->middleware('throttle:10,1,patient-code')->name('code');
    Route::post('login', [PatientAuthController::class, 'verify'])->middleware('throttle:20,1,patient-login')->name('login');

    // Many phones share one address on a mobile network, so a signed-in patient is counted by sign-in, not by address.
    Route::withoutMiddleware('throttle:api')->middleware(['throttle:1200,1,patient', 'throttle:patient', EnsurePatientToken::class])->group(function (): void {
        Route::get('me', [PatientAuthController::class, 'me'])->name('me');
        Route::post('logout', [PatientAuthController::class, 'logout'])->name('logout');
        Route::delete('account', [PatientAuthController::class, 'destroy'])->name('account.destroy');
        Route::post('devices', [PatientDeviceController::class, 'store'])->name('devices.store');
        Route::delete('devices', [PatientDeviceController::class, 'destroy'])->name('devices.destroy');
        Route::get('home', [PatientController::class, 'home'])->name('home');

        Route::get('appointments', [PatientController::class, 'appointments'])->name('appointments.index');
        Route::post('appointments', [PatientController::class, 'book'])->name('appointments.store');
        Route::get('appointments/{id}/serial', [PatientController::class, 'serial'])->whereNumber('id')->name('appointments.serial');
        Route::post('appointments/{id}/cancel', [PatientController::class, 'cancel'])->whereNumber('id')->name('appointments.cancel');

        Route::get('prescriptions', [PatientController::class, 'prescriptions'])->name('prescriptions.index');
        Route::get('prescriptions/{id}', [PatientController::class, 'prescription'])->whereNumber('id')->name('prescriptions.show');
        Route::get('reports', [PatientController::class, 'reports'])->name('reports.index');
        Route::get('reports/{id}', [PatientController::class, 'report'])->whereNumber('id')->name('reports.show');
        Route::get('bills', [PatientController::class, 'bills'])->name('bills.index');
        Route::get('bills/{id}', [PatientController::class, 'bill'])->whereNumber('id')->name('bills.show');

        // The public directory, counted by sign-in too.
        Route::get('specialties', [CatalogController::class, 'specialties'])->name('specialties');
        Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
        Route::get('doctors/{doctor}', [DoctorController::class, 'show'])->name('doctors.show');
        Route::get('chambers/{chamber}/availability', [BookingController::class, 'availability'])->whereNumber('chamber')->name('chambers.availability');
    });
});
