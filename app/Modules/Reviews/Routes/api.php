<?php

declare(strict_types=1);

use App\Modules\Reviews\Http\Controllers\Api\V1\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('doctors/{doctor}/reviews', [ReviewController::class, 'index'])->name('doctors.reviews.index');
Route::get('doctors/{doctor}/reviews/summary', [ReviewController::class, 'summary'])->name('doctors.reviews.summary');
Route::post('doctors/{doctor}/reviews', [ReviewController::class, 'store'])->middleware('throttle:5,1')->name('doctors.reviews.store');
Route::post('doctors/{doctor}/reviews/code', [ReviewController::class, 'code'])->middleware('throttle:6,1')->name('doctors.reviews.code');
