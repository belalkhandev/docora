<?php

use App\Modules\Dashboard\Http\Controllers\AppointmentController;
use App\Modules\Dashboard\Http\Controllers\AssistantController;
use App\Modules\Dashboard\Http\Controllers\BlogController;
use App\Modules\Dashboard\Http\Controllers\ChamberController;
use App\Modules\Dashboard\Http\Controllers\OverviewController;
use App\Modules\Dashboard\Http\Controllers\ProfileController;
use App\Modules\Dashboard\Http\Controllers\QueueController;
use App\Modules\Dashboard\Http\Controllers\ReviewController;
use App\Modules\Dashboard\Http\Controllers\SettingsController;
use App\Modules\Dashboard\Http\Controllers\SmsController;
use App\Modules\Dashboard\Http\Controllers\SmsSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:doctor,assistant', 'contacts.verified', 'inertia'])
    ->prefix('dashboard')
    ->name('dashboard.')
    ->group(function (): void {
        Route::middleware(['doctor.access', 'assistant.can:appointments.view'])->get('/', OverviewController::class)->name('index');

        Route::prefix('appointments')->name('appointments.')->middleware('doctor.access:appointments')->group(function (): void {
            Route::get('/', [AppointmentController::class, 'index'])->middleware('assistant.can:appointments.view')->name('index');
            Route::get('new', [AppointmentController::class, 'create'])->middleware('assistant.can:appointments.book')->name('create');
            Route::post('/', [AppointmentController::class, 'store'])->middleware('assistant.can:appointments.book')->name('store');
            Route::get('{id}/edit', [AppointmentController::class, 'edit'])->whereNumber('id')->middleware('assistant.can:appointments.view')->name('edit');
            Route::put('{id}', [AppointmentController::class, 'update'])->whereNumber('id')->middleware('assistant.can:appointments.book')->name('update');
            Route::patch('{id}/status', [AppointmentController::class, 'status'])->whereNumber('id')->middleware('assistant.can:appointments.book,appointments.status')->name('status');

            Route::middleware('assistant.can:appointments.status')->group(function (): void {
                Route::get('queue', [QueueController::class, 'index'])->name('queue');
                Route::post('queue/{chamber}/next', [QueueController::class, 'next'])->whereNumber('chamber')->name('queue.next');
                Route::post('queue/{chamber}/call/{appointment}', [QueueController::class, 'call'])->whereNumber(['chamber', 'appointment'])->name('queue.call');
                Route::post('queue/{chamber}/recall', [QueueController::class, 'recall'])->whereNumber('chamber')->name('queue.recall');
                Route::post('queue/{chamber}/token', [QueueController::class, 'token'])->whereNumber('chamber')->name('queue.token');
            });
        });

        Route::middleware('role:doctor')->group(function (): void {
            Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::post('profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
            Route::post('profile/signature', [ProfileController::class, 'signature'])->name('profile.signature');
            Route::delete('profile/signature', [ProfileController::class, 'removeSignature'])->name('profile.signature.destroy');

            Route::get('chambers', [ChamberController::class, 'index'])->name('chambers.index');
            Route::get('chambers/create', [ChamberController::class, 'create'])->name('chambers.create');
            Route::post('chambers', [ChamberController::class, 'store'])->name('chambers.store');
            Route::get('chambers/{id}', [ChamberController::class, 'show'])->whereNumber('id')->name('chambers.show');
            Route::put('chambers/{id}', [ChamberController::class, 'update'])->whereNumber('id')->name('chambers.update');
            Route::patch('chambers/{id}/active', [ChamberController::class, 'active'])->whereNumber('id')->name('chambers.active');
            Route::delete('chambers/{id}', [ChamberController::class, 'destroy'])->whereNumber('id')->name('chambers.destroy');
        });

        Route::middleware(['role:doctor', 'doctor.access'])->group(function (): void {
            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

            Route::prefix('settings/sms')->name('settings.sms.')->group(function (): void {
                Route::get('/', [SmsSettingsController::class, 'edit'])->name('edit');
                Route::put('/', [SmsSettingsController::class, 'update'])->name('update');
                Route::patch('switches', [SmsSettingsController::class, 'switches'])->name('switches');
                Route::put('templates/{kind}', [SmsSettingsController::class, 'template'])->name('template');
                Route::post('custom', [SmsSettingsController::class, 'storeCustom'])->name('custom.store');
                Route::put('custom/{id}', [SmsSettingsController::class, 'updateCustom'])->whereNumber('id')->name('custom.update');
                Route::delete('custom/{id}', [SmsSettingsController::class, 'destroyCustom'])->whereNumber('id')->name('custom.destroy');
            });

            Route::prefix('sms')->name('sms.')->group(function (): void {
                Route::get('/', [SmsController::class, 'overview'])->name('index');
                Route::get('logs', [SmsController::class, 'logs'])->name('logs');
                Route::get('send', [SmsController::class, 'compose'])->name('compose');
                Route::post('send', [SmsController::class, 'send'])->name('send');
                Route::get('buy', [SmsController::class, 'buy'])->name('buy');
                Route::post('buy', [SmsController::class, 'purchase'])->name('purchase');
                Route::post('buy/online', [SmsController::class, 'purchaseOnline'])->middleware('throttle:10,1')->name('purchase.online');
            });

            Route::get('reviews', ReviewController::class)->name('reviews.index');

            Route::prefix('blogs')->name('blogs.')->group(function (): void {
                Route::get('/', [BlogController::class, 'index'])->name('index');
                Route::get('new', [BlogController::class, 'create'])->name('create');
                Route::post('/', [BlogController::class, 'store'])->name('store');
                Route::post('images', [BlogController::class, 'image'])->middleware('throttle:30,1')->name('image');
                Route::get('{id}/edit', [BlogController::class, 'edit'])->whereNumber('id')->name('edit');
                Route::put('{id}', [BlogController::class, 'update'])->whereNumber('id')->name('update');
                Route::delete('{id}', [BlogController::class, 'destroy'])->whereNumber('id')->name('destroy');
            });

            Route::get('assistants', [AssistantController::class, 'index'])->name('assistants.index');
            Route::post('assistants', [AssistantController::class, 'store'])->name('assistants.store');
            Route::put('assistants/{id}', [AssistantController::class, 'update'])->whereNumber('id')->name('assistants.update');
            Route::delete('assistants/{id}', [AssistantController::class, 'destroy'])->whereNumber('id')->name('assistants.destroy');
        });
    });
