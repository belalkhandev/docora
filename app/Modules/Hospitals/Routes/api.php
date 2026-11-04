<?php

declare(strict_types=1);

use App\Modules\Hospitals\Http\Controllers\Api\V1\HospitalController;
use Illuminate\Support\Facades\Route;

Route::get('hospitals', [HospitalController::class, 'index'])->name('hospitals.index');
Route::get('hospitals/{hospital}', [HospitalController::class, 'show'])->name('hospitals.show');
