<?php

use App\Modules\Prescriptions\Http\Controllers\Api\PrescriptionApiController as Rx;
use Illuminate\Support\Facades\Route;

return function (): void {
    Route::middleware('assistant.can:prescriptions.draft')->group(function (): void {
        Route::get('drugs', [Rx::class, 'drugs'])->name('drugs');
        Route::get('drugs/alternatives', [Rx::class, 'alternatives'])->name('drugs.alternatives');
        Route::get('dosage', [Rx::class, 'dosage'])->name('dosage');
        Route::get('terms', [Rx::class, 'terms'])->name('terms');
        Route::get('generic', [Rx::class, 'generic'])->name('generic');
        Route::get('custom-suggestions', [Rx::class, 'customSuggestions'])->name('custom-suggestions');
        Route::post('safety-check', [Rx::class, 'safety'])->name('safety');
        Route::get('templates', [Rx::class, 'templates'])->name('templates.index');
        Route::get('settings', [Rx::class, 'settings'])->name('settings.show');
        Route::post('prescriptions', [Rx::class, 'start'])->name('start');
        Route::put('prescriptions/{id}', [Rx::class, 'update'])->whereNumber('id')->name('update');
        Route::post('prescriptions/{id}/submit', [Rx::class, 'submit'])->whereNumber('id')->name('submit');
    });

    Route::middleware('assistant.can:appointments.view,prescriptions.draft')->group(function (): void {
        Route::get('patients', [Rx::class, 'patients'])->name('patients.index');
        Route::get('patients/list', [Rx::class, 'patientList'])->name('patients.list');
        Route::get('patients/{id}', [Rx::class, 'showPatient'])->whereNumber('id')->name('patients.show');
    });

    Route::middleware('assistant.can:patients.manage')->group(function (): void {
        Route::post('patients', [Rx::class, 'storePatient'])->name('patients.store');
        Route::put('patients/{id}', [Rx::class, 'updatePatient'])->whereNumber('id')->name('patients.update');
        Route::post('patients/{id}/vitals', [Rx::class, 'storeVitals'])->whereNumber('id')->name('patients.vitals.store');
        Route::delete('patients/{id}/vitals/{vital}', [Rx::class, 'destroyVitals'])->whereNumber(['id', 'vital'])->name('patients.vitals.destroy');
    });

    Route::middleware('assistant.can:prescriptions.draft,prescriptions.view')->group(function (): void {
        Route::get('prescriptions', [Rx::class, 'index'])->name('index');
        Route::get('prescriptions/overview', [Rx::class, 'overview'])->name('overview');
        Route::get('prescriptions/written', [Rx::class, 'written'])->name('written');
        Route::get('prescriptions/{id}', [Rx::class, 'show'])->whereNumber('id')->name('show');
    });

    Route::middleware('role:doctor')->group(function (): void {
        Route::put('dosage-defaults', [Rx::class, 'saveDosageDefault'])->name('dosage-defaults.save');
        Route::delete('dosage-defaults/{id}', [Rx::class, 'destroyDosageDefault'])->whereNumber('id')->name('dosage-defaults.destroy');
        Route::post('templates', [Rx::class, 'storeTemplate'])->name('templates.store');
        Route::put('templates/{id}', [Rx::class, 'updateTemplate'])->whereNumber('id')->name('templates.update');
        Route::delete('templates/{id}', [Rx::class, 'destroyTemplate'])->whereNumber('id')->name('templates.destroy');
        Route::put('settings/{part}', [Rx::class, 'saveSettings'])->whereIn('part', ['layout', 'print', 'presets'])->name('settings.save');
        Route::post('prescriptions/{id}/finalize', [Rx::class, 'finalize'])->whereNumber('id')->name('finalize');
        Route::post('prescriptions/{id}/follow-up', [Rx::class, 'followUp'])->whereNumber('id')->name('follow-up');
        Route::post('prescriptions/{id}/amend', [Rx::class, 'amend'])->whereNumber('id')->name('amend');
        Route::post('prescriptions/{id}/void', [Rx::class, 'void'])->whereNumber('id')->name('void');
        Route::delete('prescriptions/{id}', [Rx::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::delete('patients/{id}', [Rx::class, 'destroyPatient'])->whereNumber('id')->name('patients.destroy');
    });
};
