<?php

use App\Modules\Billing\Http\Controllers\BillingController;
use App\Modules\Billing\Http\Controllers\OnlinePaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:doctor', 'contacts.verified', 'inertia'])
    ->prefix('dashboard/billing')
    ->name('dashboard.billing.')
    ->group(function (): void {
        Route::get('/', [BillingController::class, 'index'])->name('index');
        Route::post('/', [BillingController::class, 'store'])->name('store');
        Route::post('/online', [OnlinePaymentController::class, 'store'])->middleware('throttle:10,1')->name('online');
        Route::post('/trial', [BillingController::class, 'startTrial'])->name('trial');
    });

Route::get('payments/eps/return/{reference}', [OnlinePaymentController::class, 'finish'])
    ->middleware('throttle:30,1')
    ->whereNumber('reference')
    ->name('payments.eps.return');
