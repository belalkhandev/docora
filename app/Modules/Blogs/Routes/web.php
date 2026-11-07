<?php

declare(strict_types=1);

use App\Modules\Blogs\Http\Controllers\Web\BlogController;
use Illuminate\Support\Facades\Route;

Route::localized(function (): void {
    Route::get('blog', [BlogController::class, 'feed'])->name('blog.index');
    Route::get('doctors/{doctor}/blogs', [BlogController::class, 'index'])->name('doctors.blogs.index');
    Route::get('doctors/{doctor}/blogs/{post}', [BlogController::class, 'show'])->name('doctors.blogs.show');
});
