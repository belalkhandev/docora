<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// The default locale is served without a prefix, so /bn/... was its old address: send it to the clean URL.
Route::get(config('docora.default_locale').'/{path?}', function (?string $path = null) {
    $query = request()->getQueryString();

    return redirect('/'.ltrim((string) $path, '/').($query ? '?'.$query : ''), 301);
})->where('path', '.*')->name('locale.legacy');
