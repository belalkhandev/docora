<?php

declare(strict_types=1);

namespace App\Modules\Blogs\Data;

use Spatie\LaravelData\Data;

final class BlogInputData extends Data
{
    public function __construct(
        public string $title,
        public string $excerpt,
        public string $category,
        public string $content_html,
        public string $status = 'draft',
        public ?string $cover_image_url = null,
    ) {}

    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['required', 'string', 'max:400'],
            'category' => ['required', 'string', 'max:80'],
            'content_html' => ['required', 'string', 'min:20', 'max:200000'],
            'status' => ['required', 'in:draft,published'],
            'cover_image_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
