<?php

declare(strict_types=1);

namespace App\Modules\Blogs\Services;

use App\Modules\Blogs\Data\BlogInputData;
use App\Modules\Blogs\Data\BlogPostData;
use App\Modules\Blogs\Models\BlogPost;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Mews\Purifier\Facades\Purifier;

final class BlogService
{
    private const string IMAGES = '/storage/articles';

    private const array LIST_COLUMNS = ['id', 'slug', 'title', 'excerpt', 'category', 'cover_image_url', 'read_minutes', 'status', 'published_at'];

    public function publicList(string $doctorSlug, int $page = 1, int $perPage = 9): LengthAwarePaginator
    {
        $doctorId = $this->publishedDoctorId($doctorSlug);

        return BlogPost::query()
            ->published()
            ->where('doctor_id', $doctorId)
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate($perPage, self::LIST_COLUMNS, 'page', $page)
            ->through(fn (BlogPost $post): BlogPostData => BlogPostData::summary($post, $doctorSlug));
    }

    /** Published articles from every published doctor, newest first. */
    public function feed(int $page = 1, int $perPage = 12): LengthAwarePaginator
    {
        return BlogPost::query()
            ->published()
            ->whereHas('doctor', fn ($query) => $query->published())
            ->with('doctor:id,slug')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate($perPage, [...self::LIST_COLUMNS, 'doctor_id'], 'page', $page)
            ->through(fn (BlogPost $post): BlogPostData => BlogPostData::summary($post, $post->doctor->slug));
    }

    public function latest(int $doctorId, string $doctorSlug, int $limit = 3): array
    {
        return BlogPost::query()
            ->published()
            ->where('doctor_id', $doctorId)
            ->orderByDesc('published_at')->limit($limit)
            ->get(self::LIST_COLUMNS)
            ->map(fn (BlogPost $post): BlogPostData => BlogPostData::summary($post, $doctorSlug))
            ->all();
    }

    public function publicShow(string $doctorSlug, string $postSlug): BlogPostData
    {
        $post = BlogPost::query()
            ->published()
            ->where('doctor_id', $this->publishedDoctorId($doctorSlug))
            ->where('slug', $postSlug)
            ->firstOrFail();

        return BlogPostData::detail($post, $doctorSlug);
    }

    public function list(DoctorScope $scope, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return BlogPost::query()
            ->where('doctor_id', $scope->doctorId)
            ->orderByDesc('id')
            ->paginate($perPage, self::LIST_COLUMNS, 'page', $page)
            ->through(fn (BlogPost $post): BlogPostData => BlogPostData::summary($post));
    }

    public function find(DoctorScope $scope, int $id): BlogPostData
    {
        return BlogPostData::detail($this->owned($scope, $id));
    }

    public function create(DoctorScope $scope, BlogInputData $data): BlogPostData
    {
        $html = $this->clean($data->content_html);

        $post = BlogPost::query()->create([
            'doctor_id' => $scope->doctorId,
            'slug' => $this->uniqueSlug($scope->doctorId, $data->title),
            'title' => $data->title,
            'excerpt' => $data->excerpt,
            'category' => $data->category,
            'cover_image_url' => $data->cover_image_url,
            'content_html' => $html,
            'read_minutes' => $this->readMinutes($html),
            'status' => $data->status,
            'published_at' => $data->status === 'published' ? now() : null,
        ]);

        return BlogPostData::detail($post);
    }

    public function update(DoctorScope $scope, int $id, BlogInputData $data): BlogPostData
    {
        $post = $this->owned($scope, $id);
        $html = $this->clean($data->content_html);

        $post->update([
            'title' => $data->title,
            'excerpt' => $data->excerpt,
            'category' => $data->category,
            'cover_image_url' => $data->cover_image_url,
            'content_html' => $html,
            'read_minutes' => $this->readMinutes($html),
            'status' => $data->status,
            'published_at' => $data->status === 'published' ? ($post->published_at ?? now()) : $post->published_at,
        ]);

        return BlogPostData::detail($post);
    }

    public function delete(DoctorScope $scope, int $id): void
    {
        $this->owned($scope, $id)->delete();
    }

    public function adminList(?string $status, int $page, int $perPage = 20): LengthAwarePaginator
    {
        return BlogPost::query()
            ->join('doctors', 'doctors.id', '=', 'blog_posts.doctor_id')
            ->when($status, fn ($query, string $value) => $query->where('blog_posts.status', $value))
            ->orderByDesc('blog_posts.id')
            ->paginate($perPage, ['blog_posts.id', 'blog_posts.title', 'blog_posts.slug', 'blog_posts.status', 'blog_posts.category', 'blog_posts.published_at', 'doctors.first_name', 'doctors.last_name', 'doctors.slug as doctor_slug'], 'page', $page);
    }

    public function setStatus(int $id, string $status): void
    {
        $post = BlogPost::query()->findOrFail($id);
        $post->update(['status' => $status, 'published_at' => $status === 'published' ? ($post->published_at ?? now()) : $post->published_at]);
    }

    private function owned(DoctorScope $scope, int $id): BlogPost
    {
        return BlogPost::query()->where('doctor_id', $scope->doctorId)->findOrFail($id);
    }

    private function publishedDoctorId(string $slug): int
    {
        $id = Doctor::query()->published()->where('slug', $slug)->value('id');

        abort_if($id === null, 404);

        return $id;
    }

    public function clean(string $html): string
    {
        $html = str_replace('src="'.url(self::IMAGES), 'src="'.self::IMAGES, $html);

        return (string) preg_replace_callback(
            '~<img [^>]*>~',
            fn (array $match): string => preg_match('~ src="'.self::IMAGES.'/\d+/[A-Za-z0-9]+\.webp"~', $match[0]) === 1 ? $match[0] : '',
            (string) Purifier::clean($html, 'article'),
        );
    }

    public function storeImage(DoctorScope $scope, UploadedFile $file): string
    {
        return '/storage/'.WebpImage::store($file, "articles/{$scope->doctorId}");
    }

    public function readMinutes(string $html): int
    {
        $words = str_word_count(strip_tags($html)) ?: count(preg_split('/\s+/u', trim(strip_tags($html)), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) round($words / 180));
    }

    private function uniqueSlug(int $doctorId, string $title): string
    {
        $base = Str::slug($title) ?: 'post-'.Str::lower(Str::random(6));
        $slug = $base;
        $counter = 2;

        while (BlogPost::query()->where('doctor_id', $doctorId)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
