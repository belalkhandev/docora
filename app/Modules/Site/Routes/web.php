<?php

use App\Modules\Site\Http\Controllers\ContactController;
use App\Modules\Site\Http\Controllers\HomeController;
use App\Modules\Site\Http\Controllers\JoinController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/join-as-doctor', JoinController::class)->name('join');
    Route::get('/contact', ContactController::class)->name('contact');
});
