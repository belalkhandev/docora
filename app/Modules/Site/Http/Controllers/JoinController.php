<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class JoinController extends Controller
{
    private const int PROFILE_LIFETIME = 2000;

    private const int APPOINTMENTS_MONTHLY = 500;

    private const int FULL_MONTHLY = 1500;

    private const float SMS_NON_MASKING = 0.5;

    private const float SMS_MASKING = 1.0;

    public function __invoke(SeoBuilder $seo): View
    {
        $copy = trans('site::join', [
            'profile' => $this->money(self::PROFILE_LIFETIME),
            'appointments' => $this->money(self::APPOINTMENTS_MONTHLY),
            'full' => $this->money(self::FULL_MONTHLY),
            'nonMasking' => $this->money(self::SMS_NON_MASKING, 2),
            'masking' => $this->money(self::SMS_MASKING, 2),
        ]);

        $seo->title($copy['seo']['title'])
            ->description($copy['seo']['description'])
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $copy['nav']['label'], 'url' => locale_route('join')],
            ]);

        return view('site::join', ['copy' => $copy]);
    }

    private function money(int|float $amount, int $decimals = 0): string
    {
        return '৳'.ui_number($amount, $decimals);
    }
}
