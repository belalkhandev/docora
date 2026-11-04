<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\Api\V1\CatalogController;
use Illuminate\Support\Facades\Route;

Route::get('specialties', [CatalogController::class, 'specialties'])->name('specialties');
Route::get('areas', [CatalogController::class, 'areas'])->name('areas');
Route::get('cities', [CatalogController::class, 'cities'])->name('cities');
