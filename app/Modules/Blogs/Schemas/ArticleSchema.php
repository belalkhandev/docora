<?php

declare(strict_types=1);

namespace App\Modules\Blogs\Schemas;

use App\Modules\Blogs\Data\BlogPostData;
use App\Modules\Doctors\Data\DoctorDetailData;

final class ArticleSchema
{
    public static function make(BlogPostData $post, DoctorDetailData $doctor): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->excerpt,
            'image' => $post->cover_image_url,
            'datePublished' => $post->published_at,
            'articleSection' => $post->category,
            'mainEntityOfPage' => $post->url,
            'inLanguage' => app()->getLocale(),
            'author' => [
                '@type' => 'Physician',
                'name' => $doctor->name,
                'url' => $doctor->url,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('docora.site.name'),
                'url' => url('/'),
            ],
        ], fn (mixed $value): bool => $value !== null);
    }
}
