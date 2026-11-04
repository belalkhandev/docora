<?php

declare(strict_types=1);

namespace App\Modules\Seo\Sitemap;

use DateTimeInterface;

final readonly class SitemapEntry
{
    public function __construct(
        public string $route,
        public array $parameters = [],
        public ?DateTimeInterface $lastModified = null,
        public float $priority = 0.5,
    ) {}
}
