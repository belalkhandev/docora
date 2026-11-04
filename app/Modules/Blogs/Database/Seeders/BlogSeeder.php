<?php

declare(strict_types=1);

namespace App\Modules\Blogs\Database\Seeders;

use App\Modules\Blogs\Models\BlogPost;
use App\Modules\Blogs\Services\BlogService;
use App\Modules\Doctors\Models\Doctor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class BlogSeeder extends Seeder
{
    public function run(BlogService $blogs): void
    {
        $mock = json_decode(file_get_contents(database_path('seeders/data/mock.json')), true, flags: JSON_THROW_ON_ERROR);
        $slugs = collect($mock['doctors'])->pluck('slug', 'id');
        $doctorIds = Doctor::query()->pluck('id', 'slug');

        foreach ($mock['blogs'] as $row) {
            $doctorId = $doctorIds[$slugs[$row['doctorId']] ?? ''] ?? null;

            if ($doctorId === null) {
                continue;
            }

            $html = $blogs->clean($row['contentHtml']);

            BlogPost::query()->updateOrCreate(['doctor_id' => $doctorId, 'slug' => $row['slug']], [
                'title' => $row['title'],
                'excerpt' => $row['excerpt'],
                'category' => $row['category'],
                'cover_image_url' => $row['coverImageUrl'],
                'content_html' => $html,
                'read_minutes' => $blogs->readMinutes($html),
                'status' => $row['status'],
                'published_at' => CarbonImmutable::parse($row['publishedAt'])->toDateTimeString(),
            ]);
        }
    }
}
