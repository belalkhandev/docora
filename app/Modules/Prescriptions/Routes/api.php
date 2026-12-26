<?php

use App\Modules\Prescriptions\Http\Controllers\Api\PrescriptionApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:doctor,assistant', 'doctor.access:prescriptions'])
    ->prefix('doctor/rx')
    ->name('doctor.rx.')
    ->group(function (): void {
        (require __DIR__.'/endpoints.php')();

        Route::get('pad', [PrescriptionApiController::class, 'blankPad'])
            ->middleware('assistant.can:prescriptions.draft')
            ->name('blank-pad');

        Route::get('specialty', [PrescriptionApiController::class, 'specialty'])
            ->middleware('assistant.can:prescriptions.draft')
            ->name('specialty');

        // The website has its own pad route, which returns all chambers.
        Route::get('prescriptions/{id}/pad', [PrescriptionApiController::class, 'pad'])
            ->middleware('assistant.can:prescriptions.draft,prescriptions.view')
            ->whereNumber('id')
            ->name('pad');
    });
