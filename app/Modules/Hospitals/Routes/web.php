<?php

declare(strict_types=1);

use App\Modules\Hospitals\Http\Controllers\Web\HospitalController;
use App\Modules\Hospitals\Http\Controllers\Web\ServiceController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('hospitals', [HospitalController::class, 'index'])->name('hospitals.index');
    Route::get('services/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::get('hospitals/{hospital}', [HospitalController::class, 'show'])->name('hospitals.show');
});
