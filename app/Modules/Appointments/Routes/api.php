<?php

use App\Modules\Appointments\Http\Controllers\Api\V1\BookingController;
use App\Modules\Appointments\Http\Controllers\Api\V1\DoctorAppointmentController;
use App\Modules\Appointments\Http\Controllers\Api\V1\DoctorQueueController;
use App\Modules\Appointments\Http\Controllers\Api\V1\PatientAppointmentController;
use Illuminate\Support\Facades\Route;

Route::get('chambers/{chamber}/availability', [BookingController::class, 'availability'])->whereNumber('chamber')->name('chambers.availability');
Route::post('appointments', [BookingController::class, 'store'])->middleware('throttle:20,1')->name('appointments.store');
Route::post('appointments/otp', [BookingController::class, 'code'])->middleware('throttle:6,1')->name('appointments.otp');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('me/appointments', [PatientAppointmentController::class, 'index'])->name('me.appointments.index');
    Route::post('me/appointments/{reference}/cancel', [PatientAppointmentController::class, 'cancel'])->name('me.appointments.cancel');

    Route::middleware('role:doctor,assistant')->prefix('doctor/appointments')->name('doctor.appointments.')->group(function (): void {
        Route::get('/', [DoctorAppointmentController::class, 'index'])->middleware('assistant.can:appointments.view')->name('index');
        Route::get('stats', [DoctorAppointmentController::class, 'stats'])->middleware('assistant.can:stats.view')->name('stats');
        Route::post('/', [DoctorAppointmentController::class, 'store'])->middleware('assistant.can:appointments.book')->name('store');
        Route::get('{id}', [DoctorAppointmentController::class, 'show'])->whereNumber('id')->middleware('assistant.can:appointments.view')->name('show');
        Route::put('{id}', [DoctorAppointmentController::class, 'update'])->whereNumber('id')->middleware('assistant.can:appointments.book')->name('update');
        Route::patch('{id}/status', [DoctorAppointmentController::class, 'status'])->whereNumber('id')->middleware('assistant.can:appointments.book,appointments.status')->name('status');
    });

    Route::post('doctor/queue/calls', [DoctorQueueController::class, 'calls'])
        ->middleware(['role:doctor,assistant', 'doctor.access:appointments', 'assistant.can:appointments.status'])
        ->name('doctor.queue.calls');

    Route::middleware(['role:doctor,assistant', 'doctor.access:appointments', 'assistant.can:appointments.status'])
        ->prefix('doctor/queue/{chamber}')
        ->whereNumber(['chamber', 'appointment'])
        ->name('doctor.queue.')
        ->group(function (): void {
            Route::get('/', [DoctorQueueController::class, 'show'])->name('show');
            Route::post('next', [DoctorQueueController::class, 'next'])->name('next');
            Route::post('call/{appointment}', [DoctorQueueController::class, 'call'])->name('call');
            Route::post('recall', [DoctorQueueController::class, 'recall'])->name('recall');
        });
});
