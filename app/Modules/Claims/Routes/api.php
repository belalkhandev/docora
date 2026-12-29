<?php

use App\Modules\Claims\Http\Controllers\Api\V1\DoctorRequestController;
use Illuminate\Support\Facades\Route;

Route::post('doctors/{doctor}/claim', [DoctorRequestController::class, 'claim'])->middleware('throttle:10,1')->name('doctors.claim.store');
Route::post('doctors/{doctor}/claim/code', [DoctorRequestController::class, 'code'])->middleware('throttle:6,1')->name('doctors.claim.code');
Route::post('doctors/{doctor}/report', [DoctorRequestController::class, 'report'])->middleware('throttle:10,60')->name('doctors.report.store');
