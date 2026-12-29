<?php

use App\Modules\Claims\Http\Controllers\Web\DoctorRequestController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('doctors/{doctor}/claim', [DoctorRequestController::class, 'claim'])->name('doctors.claim');
    Route::post('doctors/{doctor}/claim', [DoctorRequestController::class, 'storeClaim'])->middleware('throttle:10,1')->name('doctors.claim.store');
    Route::get('doctors/{doctor}/report', [DoctorRequestController::class, 'report'])->name('doctors.report');
    Route::post('doctors/{doctor}/report', [DoctorRequestController::class, 'storeReport'])->middleware('throttle:10,60')->name('doctors.report.store');
});
