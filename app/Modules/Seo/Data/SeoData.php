<?php

declare(strict_types=1);

namespace App\Modules\Seo\Data;

final readonly class SeoData
{
    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public ?string $image,
        public string $type,
        public string $robots,
        public string $locale,
        public string $siteName,
        public array $alternates,
        public array $schemas,
    ) {}
}
