<?php

use App\Modules\Ai\Http\Controllers\Api\V1\AiController;
use App\Modules\Ai\Http\Controllers\Api\V1\AssistantController;
use App\Modules\Ai\Http\Controllers\Api\V1\AssistantLoginController;
use App\Modules\Ai\Http\Controllers\Api\V1\McpController;
use App\Modules\Ai\Http\Middleware\RequireAssistantLogin;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::post('ai/symptoms', [AiController::class, 'symptoms'])->middleware('throttle:10,1')->name('ai.symptoms');

Route::prefix('assistant')->name('assistant.')->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)->group(function (): void {
    Route::get('config', [AssistantController::class, 'config'])->name('config');
    Route::get('tools', [AssistantController::class, 'tools'])->name('tools');
    Route::middleware('web')->group(function (): void {
        Route::post('login/send', [AssistantLoginController::class, 'send'])->middleware('throttle:5,1')->name('login.send');
        Route::post('login/verify', [AssistantLoginController::class, 'verify'])->middleware('throttle:10,1')->name('login.verify');
    });
    Route::middleware(['web', RequireAssistantLogin::class])->group(function (): void {
        Route::post('chat', [AssistantController::class, 'chat'])->middleware('throttle:20,1')->name('chat');
        Route::post('tools/call', [AssistantController::class, 'callTool'])->middleware('throttle:60,1')->name('tools.call');
        Route::post('live-token', [AssistantController::class, 'liveToken'])->middleware('throttle:6,1')->name('live-token');
    });
    Route::post('mcp', McpController::class)->middleware('throttle:60,1')->name('mcp');
});
