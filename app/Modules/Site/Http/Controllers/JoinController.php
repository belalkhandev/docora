<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class JoinController extends Controller
{
    private const int PROFILE_LIFETIME = 1500;

    private const int APPOINTMENTS_MONTHLY = 1000;

    private const int PRESCRIPTIONS_MONTHLY = 1000;

    private const int FULL_MONTHLY = 1500;

    public function __invoke(SeoBuilder $seo): View
    {
        $copy = trans('site::join', [
            'profile' => $this->money(self::PROFILE_LIFETIME),
            'appointments' => $this->money(self::APPOINTMENTS_MONTHLY),
            'prescriptions' => $this->money(self::PRESCRIPTIONS_MONTHLY),
            'full' => $this->money(self::FULL_MONTHLY),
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
