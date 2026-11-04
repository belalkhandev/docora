<?php

declare(strict_types=1);

use App\Modules\Appointments\Http\Controllers\Web\BookingController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('doctors/{doctor}/book', [BookingController::class, 'show'])->name('doctors.book');
});
