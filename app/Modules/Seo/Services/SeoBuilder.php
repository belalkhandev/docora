<?php

declare(strict_types=1);

namespace App\Modules\Seo\Services;

use App\Modules\Locale\Services\LocaleService;
use App\Modules\Seo\Data\SeoData;
use App\Modules\Seo\Schemas\Schema;
use Illuminate\Support\Str;

final class SeoBuilder
{
    private ?string $title = null;

    private ?string $description = null;

    private ?string $canonical = null;

    private ?string $image = null;

    private string $type = 'website';

    private bool $noindex = false;

    private array $schemas = [];

    public function __construct(private readonly LocaleService $locales) {}

    public function reset(): void
    {
        $this->title = null;
        $this->description = null;
        $this->canonical = null;
        $this->image = null;
        $this->type = 'website';
        $this->noindex = false;
        $this->schemas = [];
    }

    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function description(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function canonical(string $url): static
    {
        $this->canonical = $url;

        return $this;
    }

    public function image(?string $url): static
    {
        $this->image = $url;

        return $this;
    }

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function noindex(): static
    {
        $this->noindex = true;

        return $this;
    }

    public function schema(array $schema): static
    {
        $this->schemas[] = $schema;

        return $this;
    }

    public function breadcrumbs(array $items): static
    {
        return $this->schema(Schema::breadcrumbs($items));
    }

    public function build(): SeoData
    {
        $request = request();
        $site = config('docora.site');
        $locale = app()->getLocale();

        $title = $this->title === null
            ? $site['name']
            : "{$this->title} · {$site['name']}";

        $schemas = $request->routeIs('home', '*.home')
            ? [Schema::website(), ...$this->schemas]
            : $this->schemas;

        return new SeoData(
            title: $title,
            description: Str::limit(trim(strip_tags($this->description ?? __('site::messages.description'))), 160, ''),
            canonical: $this->canonical ?? $request->url(),
            image: $this->image,
            type: $this->type,
            robots: $this->noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large',
            locale: $this->locales->openGraph($locale),
            siteName: $site['name'],
            alternates: $this->noindex ? [] : $this->locales->alternates($request),
            schemas: $schemas,
        );
    }
}
