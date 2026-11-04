<?php

declare(strict_types=1);

use App\Modules\Ai\Http\Controllers\Web\AiAssistantController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('ai-assistant', [AiAssistantController::class, 'show'])->name('ai.assistant');
    Route::post('ai-assistant', [AiAssistantController::class, 'check'])->middleware('throttle:10,1')->name('ai.assistant.check');
});
