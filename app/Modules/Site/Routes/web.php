<?php

declare(strict_types=1);

use App\Modules\Site\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('/', HomeController::class)->name('home');
});
