<?php

declare(strict_types=1);

use App\Modules\Reviews\Http\Controllers\Web\ReviewController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::post('doctors/{doctor}/reviews', [ReviewController::class, 'store'])->middleware('throttle:5,1')->name('doctors.reviews.store');
});
