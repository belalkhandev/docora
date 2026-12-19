<?php

declare(strict_types=1);

namespace App\Modules\Blogs\Http\Controllers\Web;

use App\Modules\Blogs\Schemas\ArticleSchema;
use App\Modules\Blogs\Services\BlogService;
use App\Modules\Doctors\Services\DoctorDirectoryService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class BlogController extends Controller
{
    public function __construct(
        private readonly BlogService $blogs,
        private readonly DoctorDirectoryService $doctors,
        private readonly SeoBuilder $seo,
    ) {}

    public function feed(Request $request): View
    {
        $posts = $this->blogs->feed(max(1, (int) $request->query('page', 1)));
        $url = locale_route('blog.index');

        $this->seo
            ->title(__('blogs::messages.feed_title').($posts->currentPage() > 1 ? ' — '.__('doctors::messages.page', ['page' => $posts->currentPage()]) : ''))
            ->description(__('blogs::messages.feed_description'))
            ->canonical($posts->currentPage() > 1 ? $url.'?page='.$posts->currentPage() : $url)
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => __('blogs::messages.feed_title'), 'url' => $url],
            ]);

        return view('blogs::feed', ['posts' => $posts]);
    }

    public function index(string $doctor): View
    {
        $profile = $this->doctors->profile($doctor);
        $posts = $this->blogs->latest($profile->id, $profile->slug, 100);
        $url = locale_route('doctors.blogs.index', ['doctor' => $doctor]);

        $this->seo
            ->title('Articles by '.$profile->name)
            ->description(ui('doctorSite.articles.description', ['specialty' => mb_strtolower($profile->specialtyNames())]))
            ->canonical($url)
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $profile->name, 'url' => $profile->url],
                ['name' => __('blogs::messages.articles'), 'url' => $url],
            ]);

        return view('blogs::index', ['doctor' => $profile, 'posts' => $posts]);
    }

    public function show(string $doctor, string $post): View
    {
        $profile = $this->doctors->profile($doctor);
        $article = $this->blogs->publicShow($doctor, $post);

        $this->seo
            ->title($article->title)
            ->description($article->excerpt)
            ->image($article->cover_image_url)
            ->type('article')
            ->schema(ArticleSchema::make($article, $profile))
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $profile->name, 'url' => $profile->url],
                ['name' => __('blogs::messages.articles'), 'url' => locale_route('doctors.blogs.index', ['doctor' => $doctor])],
                ['name' => $article->title, 'url' => $article->url],
            ]);

        $others = collect($this->blogs->latest($profile->id, $profile->slug, 3))->where('slug', '!=', $article->slug)->take(2)->values()->all();

        return view('blogs::show', ['doctor' => $profile, 'post' => $article, 'others' => $others]);
    }
}
