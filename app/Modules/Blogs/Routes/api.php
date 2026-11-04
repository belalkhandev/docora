<?php

declare(strict_types=1);

use App\Modules\Blogs\Http\Controllers\Api\V1\BlogController;
use Illuminate\Support\Facades\Route;

Route::get('doctors/{doctor}/blogs', [BlogController::class, 'index'])->name('doctors.blogs.index');
Route::get('doctors/{doctor}/blogs/{post}', [BlogController::class, 'show'])->name('doctors.blogs.show');

Route::middleware(['auth:sanctum', 'role:doctor'])->prefix('doctor/blogs')->name('doctor.blogs.')->group(function (): void {
    Route::get('/', [BlogController::class, 'mine'])->name('index');
    Route::post('/', [BlogController::class, 'store'])->name('store');
    Route::get('{id}', [BlogController::class, 'find'])->whereNumber('id')->name('show');
    Route::put('{id}', [BlogController::class, 'update'])->whereNumber('id')->name('update');
    Route::delete('{id}', [BlogController::class, 'destroy'])->whereNumber('id')->name('destroy');
});
