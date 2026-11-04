<?php

declare(strict_types=1);

namespace App\Modules\Blogs\Data;

use App\Modules\Blogs\Models\BlogPost;
use Spatie\LaravelData\Data;

final class BlogPostData extends Data
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $title,
        public string $excerpt,
        public string $category,
        public ?string $cover_image_url,
        public int $read_minutes,
        public string $status,
        public ?string $published_at,
        public ?string $content_html = null,
        public ?string $url = null,
    ) {}

    public static function summary(BlogPost $post, ?string $doctorSlug = null): self
    {
        return new self(
            $post->id,
            $post->slug,
            $post->title,
            $post->excerpt,
            $post->category,
            $post->cover_image_url,
            $post->read_minutes,
            $post->status,
            $post->published_at?->toIso8601String(),
            url: $doctorSlug ? locale_route('doctors.blogs.show', ['doctor' => $doctorSlug, 'post' => $post->slug]) : null,
        );
    }

    public static function detail(BlogPost $post, ?string $doctorSlug = null): self
    {
        $data = self::summary($post, $doctorSlug);
        $data->content_html = $post->content_html;

        return $data;
    }
}
