<?php

declare(strict_types=1);

use App\Modules\Locale\Services\LocaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// The language lives in a cookie, not in the URL: remember the choice and go back to the same page.
Route::get('language/{locale}', function (string $locale, Request $request, LocaleService $locales) {
    abort_unless($locales->isSupported($locale), 404);

    $previous = (string) $request->headers->get('referer');
    $sameSite = parse_url($previous, PHP_URL_HOST) === $request->getHost();
    $target = $sameSite
        ? (parse_url($previous, PHP_URL_PATH) ?: '/').(($query = parse_url($previous, PHP_URL_QUERY)) ? '?'.$query : '')
        : '/';

    return redirect($target)->withCookie(cookie(LocaleService::COOKIE, $locale, 60 * 24 * 365, '/', null, null, false, false, 'lax'));
})->name('locale.switch');

// Prefixed addresses (/bn/..., /en/...) are gone: send them to the clean URL.
foreach (config('docora.locales') as $code => $locale) {
    Route::get($code.'/{path?}', function (?string $path = null) {
        $query = request()->getQueryString();

        return redirect('/'.ltrim((string) $path, '/').($query ? '?'.$query : ''), 301);
    })->where('path', '.*')->name('locale.legacy.'.$code);
}
