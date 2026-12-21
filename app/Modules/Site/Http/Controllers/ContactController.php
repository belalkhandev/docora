<?php

namespace App\Modules\Site\Http\Controllers;

use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ContactController extends Controller
{
    public function __invoke(SeoBuilder $seo): View
    {
        $copy = trans('site::contact');

        $seo->title($copy['title'])
            ->description($copy['description'])
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $copy['title'], 'url' => locale_route('contact')],
            ]);

        return view('site::contact', ['copy' => $copy, 'email' => config('docora.site.support_email')]);
    }
}
