<?php

use App\Modules\Prescriptions\Http\Controllers\Web\PrescriptionPageController;
use App\Modules\Prescriptions\Http\Controllers\Web\VerifyPrescriptionController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('rx/{uuid}', VerifyPrescriptionController::class)->whereUuid('uuid')->middleware('throttle:60,1')->name('prescriptions.verify');
});

Route::middleware(['auth', 'role:doctor', 'doctor.access:prescriptions'])->prefix('dashboard')->group(function (): void {
    Route::middleware('inertia')->prefix('prescriptions')->name('dashboard.prescriptions.')->group(function (): void {
        Route::get('/', [PrescriptionPageController::class, 'index'])->name('index');
        Route::get('find', [PrescriptionPageController::class, 'find'])->name('find');
        Route::get('write', [PrescriptionPageController::class, 'write'])->name('write');
        Route::get('write/{id}', [PrescriptionPageController::class, 'edit'])->whereNumber('id')->name('write.show');
        Route::get('templates', [PrescriptionPageController::class, 'templates'])->name('templates');
        Route::get('patients', [PrescriptionPageController::class, 'patients'])->name('patients');
        Route::get('patients/{id}', [PrescriptionPageController::class, 'patient'])->whereNumber('id')->name('patients.show');
        Route::get('templates/new', [PrescriptionPageController::class, 'newTemplate'])->name('templates.new');
        Route::get('layout', [PrescriptionPageController::class, 'layout'])->name('layout');
        Route::get('print-layout', [PrescriptionPageController::class, 'printLayout'])->name('print-layout');
        Route::get('presets', [PrescriptionPageController::class, 'presets'])->name('presets');
    });

    Route::get('rx-api/prescriptions/{id}/pad', [PrescriptionPageController::class, 'pad'])->whereNumber('id')->name('dashboard.rx.pad');
    Route::prefix('rx-api')->name('dashboard.rx.')->group(require __DIR__.'/endpoints.php');
});
