<?php

use App\Modules\Organizations\Http\Controllers\Api\V1\AppointmentController;
use App\Modules\Organizations\Http\Controllers\Api\V1\ChamberController;
use App\Modules\Organizations\Http\Controllers\Api\V1\DoctorController;
use App\Modules\Organizations\Http\Controllers\Api\V1\LabController;
use App\Modules\Organizations\Http\Controllers\Api\V1\PatientBillController;
use App\Modules\Organizations\Http\Controllers\Api\V1\QueueController;
use App\Modules\Organizations\Http\Controllers\Api\V1\ReportController;
use App\Modules\Organizations\Http\Controllers\Api\V1\StaffController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:organization', 'org'])->prefix('org')->name('org.')->whereNumber(['id', 'chamber', 'appointment', 'membershipId'])->group(function (): void {
    Route::middleware('org.capability:appointments')->group(function (): void {
        Route::middleware('org.can:appointments.view')->group(function (): void {
            Route::get('today', [AppointmentController::class, 'today'])->name('today');
            Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
            Route::patch('appointments/{id}/status', [AppointmentController::class, 'status'])->name('appointments.status');
        });
        Route::post('appointments', [AppointmentController::class, 'store'])->middleware('org.can:appointments.manage')->name('appointments.store');

        Route::middleware('org.can:appointments.status')->prefix('queue/{chamber}')->name('queue.')->group(function (): void {
            Route::get('/', [QueueController::class, 'show'])->name('show');
            Route::post('next', [QueueController::class, 'next'])->name('next');
            Route::post('call/{appointment}', [QueueController::class, 'call'])->name('call');
            Route::post('recall', [QueueController::class, 'recall'])->name('recall');
        });

        Route::middleware('org.can:doctors.manage')->prefix('doctors/{membershipId}/chambers')->name('doctors.chambers.')->group(function (): void {
            Route::get('/', [ChamberController::class, 'index'])->name('index');
            Route::post('/', [ChamberController::class, 'store'])->name('store');
            Route::put('{id}', [ChamberController::class, 'update'])->name('update');
            Route::patch('{id}/active', [ChamberController::class, 'active'])->name('active');
        });
    });

    Route::middleware('org.capability:patient_bills')->group(function (): void {
        Route::get('day-closing', [PatientBillController::class, 'closing'])->name('bills.closing');

        Route::middleware('org.can:bills.manage')->prefix('bills')->name('bills.')->group(function (): void {
            Route::get('/', [PatientBillController::class, 'index'])->name('index');
            Route::get('draft', [PatientBillController::class, 'draft'])->name('draft');
            Route::post('/', [PatientBillController::class, 'store'])->name('store');
            Route::get('{id}', [PatientBillController::class, 'show'])->name('show');
            Route::post('{id}/payments', [PatientBillController::class, 'pay'])->name('pay');
        });

        Route::middleware('org.can:bills.adjust')->prefix('bills/{id}')->name('bills.')->group(function (): void {
            Route::post('refunds', [PatientBillController::class, 'refund'])->name('refund');
            Route::post('discount', [PatientBillController::class, 'discount'])->name('discount');
            Route::post('cancel', [PatientBillController::class, 'cancel'])->name('cancel');
        });

        Route::middleware('org.can:lab.manage')->prefix('lab')->name('lab.')->group(function (): void {
            Route::get('/', [LabController::class, 'index'])->name('index');
            Route::patch('{id}/status', [LabController::class, 'status'])->name('status');
            Route::post('{id}/report', [LabController::class, 'upload'])->middleware('throttle:60,1')->name('upload');
            Route::get('{id}/report', [LabController::class, 'report'])->name('report');
        });
    });

    Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
    Route::patch('doctors/{id}/seat', [DoctorController::class, 'seat'])->middleware(['org.capability:seats', 'org.can:seats.manage'])->name('doctors.seat');
    Route::middleware('org.can:doctors.manage')->group(function (): void {
        Route::post('doctors', [DoctorController::class, 'store'])->middleware('throttle:20,1')->name('doctors.store');
        Route::post('doctors/invitations', [DoctorController::class, 'invite'])->middleware('throttle:30,1')->name('doctors.invite');
        Route::post('doctors/invitations/{id}/resend', [DoctorController::class, 'resend'])->middleware('throttle:10,1')->name('doctors.resend');
        Route::delete('doctors/invitations/{id}', [DoctorController::class, 'cancel'])->name('doctors.cancel');
    });

    Route::middleware('org.can:staff.manage')->prefix('staff')->name('staff.')->group(function (): void {
        Route::get('/', [StaffController::class, 'index'])->name('index');
        Route::post('/', [StaffController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::patch('{id}', [StaffController::class, 'update'])->name('update');
        Route::delete('{id}', [StaffController::class, 'destroy'])->name('destroy');
    });

    Route::get('reports', ReportController::class)->middleware('org.can:reports.view')->name('reports');
});
