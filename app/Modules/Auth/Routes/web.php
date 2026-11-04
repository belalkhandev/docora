<?php

declare(strict_types=1);

use App\Modules\Auth\Http\Controllers\Web\LoginController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    });

    Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
});
