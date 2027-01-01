<?php

use App\Modules\Portal\Http\Controllers\PortalAuthController;
use App\Modules\Portal\Http\Controllers\PortalController;
use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use Illuminate\Support\Facades\Route;

Route::middleware('inertia')->prefix('patient')->name('portal.')->group(function (): void {
    Route::get('login', [PortalAuthController::class, 'login'])->name('login');
    Route::post('login', [PortalAuthController::class, 'send'])->middleware('throttle:6,1')->name('send');
    Route::get('verify', [PortalAuthController::class, 'verifyForm'])->name('verify');
    Route::post('verify', [PortalAuthController::class, 'verify'])->middleware('throttle:10,1')->name('verify.check');

    Route::middleware(EnsurePatientSession::class)->group(function (): void {
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('prescriptions', [PortalController::class, 'prescriptions'])->name('prescriptions');
        Route::get('appointments', [PortalController::class, 'appointments'])->name('appointments');
        Route::post('appointments/{id}/cancel', [PortalController::class, 'cancel'])->whereNumber('id')->name('appointments.cancel');
        Route::get('prescriptions/{id}', [PortalController::class, 'prescription'])->whereNumber('id')->name('prescriptions.show');
        Route::get('reports', [PortalController::class, 'reports'])->name('reports');
        Route::get('reports/{id}', [PortalController::class, 'report'])->whereNumber('id')->name('reports.show');
        Route::get('bills', [PortalController::class, 'bills'])->name('bills');
        Route::get('bills/{id}', [PortalController::class, 'bill'])->whereNumber('id')->name('bills.show');
        Route::post('logout', [PortalAuthController::class, 'logout'])->name('logout');
    });
});
