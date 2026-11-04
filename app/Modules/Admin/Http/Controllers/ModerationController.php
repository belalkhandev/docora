<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Blogs\Services\BlogService;
use App\Modules\Reviews\Services\ReviewService;
use App\Modules\Seo\Services\SeoBuilder;
use App\Modules\Seo\Services\SitemapCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ModerationController extends Controller
{
    public function reviews(Request $request, ReviewService $reviews, SeoBuilder $seo): View
    {
        $seo->title('Reviews')->noindex();

        return view('admin::reviews', [
            'reviews' => $reviews->adminList($request->query('search'), $request->query('status'), max(1, (int) $request->query('page', 1)))->withQueryString(),
        ]);
    }

    public function review(int $id, Request $request, ReviewService $reviews): RedirectResponse
    {
        $reviews->setVisibility($id, $request->boolean('visible'));

        return back()->with('status', 'Review updated.');
    }

    public function articles(Request $request, BlogService $blogs, SeoBuilder $seo): View
    {
        $seo->title('Articles')->noindex();

        return view('admin::articles', [
            'posts' => $blogs->adminList($request->query('status'), max(1, (int) $request->query('page', 1)))->withQueryString(),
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
