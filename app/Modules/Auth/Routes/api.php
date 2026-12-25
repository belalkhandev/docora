<?php

use App\Modules\Auth\Http\Controllers\Api\V1\AuthController;
use App\Modules\Auth\Http\Controllers\Api\V1\DeviceController;
use App\Modules\Auth\Http\Controllers\Api\V1\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
    Route::post('password/forgot', [PasswordResetController::class, 'send'])->middleware('throttle:6,1')->name('password.forgot');
    Route::post('password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.reset');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('verify', [AuthController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
        Route::post('verify/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:5,1')->name('verify.resend');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });
});

Route::middleware('auth:sanctum')->prefix('me/devices')->name('me.devices.')->group(function (): void {
    Route::post('/', [DeviceController::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::delete('/', [DeviceController::class, 'destroy'])->name('destroy');
});
