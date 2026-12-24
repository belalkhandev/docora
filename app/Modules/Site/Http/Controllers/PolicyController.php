<?php

namespace App\Modules\Site\Http\Controllers;

use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class PolicyController extends Controller
{
    public function __construct(private readonly SeoBuilder $seo) {}

    public function privacy(): View
    {
        return $this->show('privacy');
    }

    public function refund(): View
    {
        return $this->show('refund');
    }

    private function show(string $policy): View
    {
        $copy = trans("site::{$policy}");

        $this->seo->title($copy['title'])
            ->description($copy['description'])
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $copy['title'], 'url' => locale_route($policy)],
            ]);

        return view('site::policy', ['copy' => $copy, 'contact' => config('docora.site')]);
    }
}
