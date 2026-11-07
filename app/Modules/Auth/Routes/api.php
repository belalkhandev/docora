<?php

declare(strict_types=1);

use App\Modules\Auth\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('verify', [AuthController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
        Route::post('verify/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:5,1')->name('verify.resend');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });
});
