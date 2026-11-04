<?php

declare(strict_types=1);

namespace App\Modules\Seo\Http\Middleware;

use App\Modules\Seo\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

final class ApplyRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404 || ! $request->isMethod('GET')) {
            return $response;
        }

        $path = '/'.ltrim($request->path(), '/');

        $target = Cache::remember('redirect.'.md5($path), 600, fn (): array => Redirect::query()
            ->where('from_path', $path)
            ->get(['to_path', 'status_code'])
            ->map(fn (Redirect $redirect): array => $redirect->only(['to_path', 'status_code']))
            ->all());

        return $target === []
            ? $response
            : redirect($target[0]['to_path'], $target[0]['status_code']);
    }
}
