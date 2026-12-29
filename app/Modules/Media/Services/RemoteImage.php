<?php

namespace App\Modules\Media\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class RemoteImage
{
    private const int MAX_BYTES = 5 * 1024 * 1024;

    /**
     * @template TResult
     *
     * @param  list<string>  $hosts
     * @param  Closure(UploadedFile): TResult  $use
     * @return TResult
     */
    public function download(string $url, array $hosts, Closure $use): mixed
    {
        $this->guardAddress($url, $hosts);

        $path = tempnam(sys_get_temp_dir(), 'image');

        if ($path === false) {
            throw new RuntimeException('No temporary file could be made for the picture.');
        }

        try {
            $this->fetch($url, $path);

            return $use(new UploadedFile($path, 'image', null, null, true));
        } finally {
            @unlink($path);
        }
    }

    /** @param  list<string>  $hosts */
    private function guardAddress(string $url, array $hosts): void
    {
        $parts = parse_url($url) ?: [];

        $allowed = ($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), $hosts, true)
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ($parts['port'] ?? 443) === 443;

        if (! $allowed) {
            throw new RuntimeException("Pictures may not be taken from this link: {$url}");
        }
    }

    private function fetch(string $url, string $path): void
    {
        try {
            $response = Http::connectTimeout(5)
                ->timeout(20)
                ->withoutRedirecting()
                ->withOptions(['progress' => function (int $total, int $received): void {
                    if (max($total, $received) > self::MAX_BYTES) {
                        throw new RuntimeException('The picture is too large.');
                    }
                }])
                ->sink($path)
                ->get($url);
        } catch (Throwable $exception) {
            throw new RuntimeException("The picture could not be downloaded: {$url}", previous: $exception);
        }

        clearstatcache(true, $path);

        if ($response->status() !== 200) {
            throw new RuntimeException("The picture could not be downloaded ({$response->status()}): {$url}");
        }

        if ((int) filesize($path) > self::MAX_BYTES) {
            throw new RuntimeException("The picture is too large: {$url}");
        }

        if (@getimagesize($path) === false) {
            throw new RuntimeException("The link does not give a picture: {$url}");
        }
    }
}
