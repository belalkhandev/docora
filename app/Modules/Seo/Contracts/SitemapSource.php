<?php

namespace App\Modules\Seo\Contracts;

interface SitemapSource
{
    public function key(): string;

    public function entries(): iterable;
}
