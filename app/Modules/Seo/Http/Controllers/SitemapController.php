<?php

declare(strict_types=1);

namespace App\Modules\Seo\Http\Controllers;

use App\Modules\Locale\Services\LocaleService;
use App\Modules\Seo\Contracts\SitemapSource;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;

final class SitemapController extends Controller
{
    private const int TTL = 3600;

    public function __construct(private readonly LocaleService $locales) {}

    public function index(): Response
    {
        $xml = Cache::remember('sitemap.index', self::TTL, fn (): string => view('seo::sitemap-index', [
            'urls' => collect($this->sources())->map(fn (SitemapSource $source): string => route('sitemap.show', $source->key()))->all(),
        ])->render());

        return $this->xml($xml);
    }

    public function show(string $key): Response
    {
        $source = collect($this->sources())->first(fn (SitemapSource $source): bool => $source->key() === $key);

        abort_if($source === null, 404);

        $xml = Cache::remember("sitemap.{$key}", self::TTL, fn (): string => view('seo::sitemap', [
            'groups' => $this->groups($source),
        ])->render());

        return $this->xml($xml);
    }

    private function sources(): array
    {
        return iterator_to_array(app()->tagged('sitemap.sources'), false);
    }

    private function groups(SitemapSource $source): \Generator
    {
        foreach ($source->entries() as $entry) {
            $variants = [];

            foreach ($this->locales->supported() as $locale) {
                $variants[$locale] = route($this->locales->routeName($entry->route, $locale), $entry->parameters);
            }

            yield [
                'variants' => $variants,
                'default' => $variants[$this->locales->default()],
                'lastmod' => $entry->lastModified?->format('Y-m-d'),
                'priority' => number_format($entry->priority, 1),
            ];
        }
    }

    private function xml(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
