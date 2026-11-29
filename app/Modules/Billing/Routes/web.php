<?php

declare(strict_types=1);

use App\Modules\Billing\Http\Controllers\BillingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:doctor', 'contacts.verified', 'inertia'])
    ->prefix('dashboard/billing')
    ->name('dashboard.billing.')
    ->group(function (): void {
        Route::get('/', [BillingController::class, 'index'])->name('index');
        Route::post('/', [BillingController::class, 'store'])->name('store');
        Route::post('/trial', [BillingController::class, 'startTrial'])->name('trial');
    });
