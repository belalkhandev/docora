<?php

declare(strict_types=1);

use App\Modules\Assistants\Http\Controllers\Api\V1\DoctorAssistantController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:doctor', 'doctor.access'])->prefix('doctor/assistants')->name('doctor.assistants.')->group(function (): void {
    Route::get('/', [DoctorAssistantController::class, 'index'])->name('index');
    Route::get('permissions', [DoctorAssistantController::class, 'permissions'])->name('permissions');
    Route::post('/', [DoctorAssistantController::class, 'store'])->name('store');
    Route::put('{id}', [DoctorAssistantController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('{id}', [DoctorAssistantController::class, 'destroy'])->whereNumber('id')->name('destroy');
});
