<?php

declare(strict_types=1);

use App\Modules\Doctors\Http\Controllers\Api\V1\DoctorController;
use App\Modules\Doctors\Http\Controllers\Api\V1\DoctorRegistrationController;
use Illuminate\Support\Facades\Route;

Route::post('doctor/register', DoctorRegistrationController::class)->middleware('throttle:10,1')->name('doctor.register');
Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
Route::get('doctors/{doctor}', [DoctorController::class, 'show'])->name('doctors.show');
