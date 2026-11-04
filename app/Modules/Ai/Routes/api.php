<?php

declare(strict_types=1);

use App\Modules\Ai\Http\Controllers\Api\V1\AiController;
use Illuminate\Support\Facades\Route;

Route::post('ai/symptoms', [AiController::class, 'symptoms'])->middleware('throttle:10,1')->name('ai.symptoms');
