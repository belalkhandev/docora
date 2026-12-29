<?php

namespace App\Modules\Site\Http\Controllers;

use App\Modules\Billing\Enums\Product;
use App\Modules\Billing\Services\PricingService;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgProduct;
use App\Modules\Organizations\Services\OrgPricingService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class JoinController extends Controller
{
    public function __invoke(SeoBuilder $seo, PricingService $pricing): View
    {
        $trialDays = max(0, (int) config('billing.trial_days'));
        $term = $pricing->quote(Product::Profile)->term === 'yearly' ? 'yearly' : 'lifetime';

        $copy = trans('site::join', [
            'profileTerm' => trans("site::join.terms.{$term}.paid"),
            'profileKeep' => trans("site::join.terms.{$term}.keep"),
            'profile' => $this->money($pricing->quote(Product::Profile)->final),
            'appointments' => $this->money($pricing->quote(Product::Appointments)->final),
            'prescriptions' => $this->money($pricing->quote(Product::Prescriptions)->final),
            'days' => ui_number($trialDays, 0),
        ]);

        if ($trialDays === 0) {
            unset($copy['plans']['trial']);
        }

        $copy['plans']['items'][0]['period'] = $copy['terms'][$term]['period'];

        foreach ([Product::Profile, Product::Appointments, Product::Prescriptions] as $index => $product) {
            $quote = $pricing->quote($product);

            if ($quote->saved > 0) {
                $copy['plans']['items'][$index]['was'] = $this->money($quote->base);
                $copy['plans']['items'][$index]['off'] = $quote->isFree
                    ? $copy['plans']['free']
                    : str_replace(':percent', ui_number((int) round($quote->saved / $quote->base * 100), 0), $copy['plans']['off']);
            }
        }

        $seo->title($copy['seo']['title'])
            ->description($copy['seo']['description'])
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $copy['nav']['label'], 'url' => locale_route('join')],
            ]);

        return view('site::join', ['copy' => $copy, 'videos' => config('docora.join.videos')]);
    }

    public function organization(SeoBuilder $seo, OrgPricingService $pricing): View
    {
        $copy = trans('site::organizations', ['appointments' => $this->money($pricing->perSeat(OrgProduct::SeatAppointments, 1))]);
        $tiers = $pricing->tiers();

        $plans = array_map(fn (OrgProduct $product): array => [
            ...$copy['plans']['items'][$product->value],
            'price' => $this->money($pricing->perSeat($product, 1)),
            'period' => $copy['plans']['period'],
            'tiers' => collect($tiers[$product->value])
                ->pluck('min_seats')
                ->filter(fn (int $seats): bool => $seats > 1)
                ->map(fn (int $seats): string => strtr($copy['plans']['tier'], [':price' => $this->money($pricing->perSeat($product, $seats)), ':count' => ui_number($seats, 0)]))
                ->values()
                ->all(),
        ], [OrgProduct::SeatAppointments, OrgProduct::SeatPrescriptions]);

        $seo->title($copy['seo']['title'])
            ->description($copy['seo']['description'])
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $copy['nav'], 'url' => locale_route('join.organization')],
            ]);

        return view('site::organizations', ['copy' => $copy, 'plans' => $plans, 'types' => OrganizationType::cases()]);
    }

    /** For someone who has not said yet whether they join as a doctor or as an organization. */
    public function choose(SeoBuilder $seo): View
    {
        $copy = trans('site::join.choose');

        $seo->title($copy['title'])
            ->description($copy['description'])
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => $copy['title'], 'url' => locale_route('join.choose')],
            ]);

        return view('site::join-choose', ['copy' => $copy]);
    }

    private function money(int|float $amount): string
    {
        return '৳'.ui_number($amount, 0);
    }
}
