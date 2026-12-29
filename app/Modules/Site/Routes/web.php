<?php

use App\Modules\Site\Http\Controllers\ContactController;
use App\Modules\Site\Http\Controllers\HomeController;
use App\Modules\Site\Http\Controllers\JoinController;
use App\Modules\Site\Http\Controllers\PolicyController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/join', [JoinController::class, 'choose'])->name('join.choose');
    Route::get('/join-as-doctor', JoinController::class)->name('join');
    Route::get('/for-organizations', [JoinController::class, 'organization'])->name('join.organization');
    Route::get('/contact', ContactController::class)->name('contact');
    Route::get('/privacy-policy', [PolicyController::class, 'privacy'])->name('privacy');
    Route::get('/refund-policy', [PolicyController::class, 'refund'])->name('refund');
});
