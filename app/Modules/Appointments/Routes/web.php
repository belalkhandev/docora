<?php

declare(strict_types=1);

use App\Modules\Appointments\Http\Controllers\Web\BookingController;
use App\Modules\Appointments\Http\Controllers\Web\QueueDisplayController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('doctors/{doctor}/book', [BookingController::class, 'show'])->name('doctors.book');

    Route::middleware('throttle:120,1,queue')->group(function (): void {
        Route::get('q/{token}', [QueueDisplayController::class, 'display'])->name('queue.display');
        Route::get('q/{token}/state', [QueueDisplayController::class, 'state'])->name('queue.state');
        Route::get('s/{reference}', [QueueDisplayController::class, 'patient'])->where('reference', 'APT-[A-Z0-9]{8}')->name('queue.patient');
        Route::get('s/{reference}/state', [QueueDisplayController::class, 'patientState'])->where('reference', 'APT-[A-Z0-9]{8}')->name('queue.patient.state');
    });
});
