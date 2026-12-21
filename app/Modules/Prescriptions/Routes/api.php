<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:doctor,assistant', 'doctor.access:prescriptions'])
    ->prefix('doctor/rx')
    ->name('doctor.rx.')
    ->group(require __DIR__.'/endpoints.php');
