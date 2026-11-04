<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:doctor'])
    ->prefix('doctor/rx')
    ->name('doctor.rx.')
    ->group(require __DIR__.'/endpoints.php');
