<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Modules\Billing\Enums\Product;
use App\Modules\Billing\Services\PricingService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class JoinController extends Controller
{
    public function __invoke(SeoBuilder $seo, PricingService $pricing): View
    {
        $copy = trans('site::join', [
            'profile' => $this->money($pricing->quote(Product::Profile)->final),
            'appointments' => $this->money($pricing->quote(Product::Appointments)->final),
            'prescriptions' => $this->money($pricing->quote(Product::Prescriptions)->final),
        ]);

        $seo->title($copy['seo']['title'])
            ->description($copy['seo']['description'])
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $copy['nav']['label'], 'url' => locale_route('join')],
            ]);

        return view('site::join', ['copy' => $copy, 'videos' => config('docora.join.videos')]);
    }

    private function money(int|float $amount): string
    {
        return '৳'.ui_number($amount, 0);
    }
}
