<?php

declare(strict_types=1);

namespace App\Modules\Seo\Contracts;

interface SitemapSource
{
    public function key(): string;

    public function entries(): iterable;
}
