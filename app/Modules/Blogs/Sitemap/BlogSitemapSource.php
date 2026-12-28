<?php

namespace App\Modules\Blogs\Sitemap;

use App\Modules\Blogs\Models\BlogPost;
use App\Modules\Seo\Contracts\SitemapSource;
use App\Modules\Seo\Sitemap\SitemapEntry;

final class BlogSitemapSource implements SitemapSource
{
    public function key(): string
    {
        return 'articles';
    }

    public function entries(): iterable
    {
        $posts = BlogPost::query()
            ->published()
            ->join('doctors', 'doctors.id', '=', 'blog_posts.doctor_id')
            ->where('doctors.status', 'published')
            ->where('doctors.is_listed', true)
            ->select(['blog_posts.id', 'blog_posts.slug', 'blog_posts.updated_at', 'doctors.slug as doctor_slug'])
            ->orderBy('blog_posts.id')
            ->lazyById(500, 'blog_posts.id', 'id');

        foreach ($posts as $post) {
            yield new SitemapEntry('doctors.blogs.show', ['doctor' => $post->getAttribute('doctor_slug'), 'post' => $post->slug], $post->updated_at, 0.6);
        }
    }
}
