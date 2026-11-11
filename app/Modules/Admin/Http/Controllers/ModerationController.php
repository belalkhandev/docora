<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Blogs\Services\BlogService;
use App\Modules\Reviews\Services\ReviewService;
use App\Modules\Seo\Services\SitemapCache;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class ModerationController extends Controller
{
    public function reviews(Request $request, ReviewService $reviews): Response
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $page = $reviews->adminList($search, $status, max(1, (int) $request->query('page', 1)));
        $page->through(fn ($review): array => [
            'id' => $review->id,
            'patient_name' => $review->patient_name,
            'doctor_name' => trim("{$review->first_name} {$review->last_name}"),
            'doctor_slug' => $review->doctor_slug,
            'rating' => (int) $review->rating,
            'comment' => $review->comment,
            'status' => $review->status,
            'verified' => (bool) $review->verified,
            'created_at' => $review->created_at?->toIso8601String(),
        ]);

        return Inertia::render('Admin/Reviews/Index', [
            'reviews' => Paginate::props($page),
            'filters' => ['search' => is_string($search) ? $search : null, 'status' => is_string($status) ? $status : null],
        ]);
    }

    public function review(int $id, Request $request, ReviewService $reviews): RedirectResponse
    {
        $reviews->setVisibility($id, $request->boolean('visible'));

        return back()->with('status', 'Review updated.');
    }

    public function articles(Request $request, BlogService $blogs): Response
    {
        $status = $request->query('status');

        $page = $blogs->adminList($status, max(1, (int) $request->query('page', 1)));
        $page->through(fn ($post): array => [
            'id' => $post->id,
            'title' => $post->title,
            'category' => $post->category,
            'author' => trim("{$post->first_name} {$post->last_name}"),
            'status' => $post->status,
        ]);

        return Inertia::render('Admin/Articles/Index', [
            'posts' => Paginate::props($page),
            'filters' => ['status' => is_string($status) ? $status : null],
        ]);
    }

    public function article(int $id, Request $request, BlogService $blogs, SitemapCache $sitemap): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:draft,published']])['status'];

        $blogs->setStatus($id, $status);
        $sitemap->flush();

        return back()->with('status', 'Article updated.');
    }
}
