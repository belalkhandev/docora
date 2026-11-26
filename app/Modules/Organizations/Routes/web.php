<?php

declare(strict_types=1);

use App\Modules\Organizations\Http\Controllers\OverviewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['b2b', 'auth', 'role:organization', 'org', 'inertia'])
    ->prefix('org')
    ->name('org.')
    ->group(function (): void {
        Route::get('/', OverviewController::class)->name('index');
    });
