<?php

use App\Modules\Auth\Http\Controllers\Web\AdminLoginController;
use App\Modules\Auth\Http\Controllers\Web\ContactVerificationController;
use App\Modules\Auth\Http\Controllers\Web\LoginController;
use App\Modules\Auth\Http\Controllers\Web\PasswordController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
        Route::get('admin/login', [AdminLoginController::class, 'create'])->name('admin.login');
        Route::post('admin/login', [AdminLoginController::class, 'store'])->middleware('throttle:5,1')->name('admin.login.store');
        Route::get('forgot-password', [PasswordController::class, 'forgot'])->name('password.forgot');
        Route::get('start', [PasswordController::class, 'start'])->name('password.start');
    });

    Route::middleware('auth')->prefix('register/verify')->group(function (): void {
        Route::get('/', [ContactVerificationController::class, 'show'])->name('verification.show');
        Route::post('/', [ContactVerificationController::class, 'verify'])->middleware('throttle:10,1')->name('verification.verify');
        Route::post('resend', [ContactVerificationController::class, 'resend'])->middleware('throttle:5,1')->name('verification.resend');
    });

    Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
});
