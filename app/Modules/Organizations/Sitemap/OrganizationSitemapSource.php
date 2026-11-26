<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Sitemap;

use App\Modules\Organizations\Services\OrgPublicPages;
use App\Modules\Seo\Contracts\SitemapSource;
use App\Modules\Seo\Sitemap\SitemapEntry;

final readonly class OrganizationSitemapSource implements SitemapSource
{
    public function __construct(private OrgPublicPages $pages) {}

    public function key(): string
    {
        return 'organizations';
    }

    public function entries(): iterable
    {
        if (! config('b2b.enabled')) {
            return;
        }

        yield new SitemapEntry('organizations.index', priority: 0.6);

        // Pages linked to a public hospital live at the hospital's URL, which the hospital sitemap already lists.
        foreach ($this->pages->live()->whereNull('hospital_id')->with('page:id,organization_id,updated_at')->orderBy('id')->lazyById(500) as $organization) {
            yield new SitemapEntry('organizations.show', ['organization' => $organization->slug], $organization->page?->updated_at, 0.6);
        }
    }
}
