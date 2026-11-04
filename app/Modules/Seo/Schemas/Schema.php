<?php

declare(strict_types=1);

namespace App\Modules\Seo\Schemas;

final class Schema
{
    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => config('docora.site.name'),
            'url' => url('/'),
            'inLanguage' => app()->getLocale(),
        ];
    }

    public static function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                fn (array $item, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item['name'],
                    'item' => $item['url'],
                ],
                array_values($items),
                array_keys(array_values($items)),
            ),
        ];
    }
}
