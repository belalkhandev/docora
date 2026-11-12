<?php

declare(strict_types=1);

use App\Modules\Billing\Enums\Product;
use App\Modules\Billing\Models\BillingCampaign;
use App\Modules\Billing\Models\BillingPrice;
use App\Modules\Billing\Services\PricingService;
use Illuminate\Support\Carbon;

function campaign(array $items, array $state = []): BillingCampaign
{
    $campaign = BillingCampaign::query()->create([
        'name' => 'Launch offer',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDay(),
        'is_active' => true,
        ...$state,
    ]);

    foreach ($items as $product => [$type, $value]) {
        $campaign->items()->create(['product' => $product, 'type' => $type, 'value' => $value]);
    }

    return $campaign;
}

afterEach(fn () => Carbon::setTestNow());

it('starts with the configured prices and no discount', function (): void {
    $quote = app(PricingService::class)->quote(Product::Profile);

    expect($quote->base)->toBe(2000.0)
        ->and($quote->final)->toBe(2000.0)
        ->and($quote->term)->toBe('lifetime')
        ->and($quote->source)->toBe('none')
        ->and(app(PricingService::class)->quote(Product::Appointments)->base)->toBe(500.0)
        ->and(app(PricingService::class)->quote(Product::Prescriptions)->base)->toBe(1000.0);
});

it('applies a standing discount only inside its window', function (): void {
    Carbon::setTestNow('2026-11-10 12:00:00');

    BillingPrice::query()->where('product', 'appointments')->update([
        'discount_type' => 'percent',
        'discount_value' => 20,
        'discount_starts_at' => '2026-11-11 00:00:00',
        'discount_ends_at' => '2026-11-20 00:00:00',
    ]);

    $service = app(PricingService::class);

    expect($service->quote(Product::Appointments)->final)->toBe(500.0);

    Carbon::setTestNow('2026-11-15 12:00:00');
    $quote = $service->quote(Product::Appointments);

    expect($quote->final)->toBe(400.0)->and($quote->saved)->toBe(100.0)->and($quote->source)->toBe('discount');

    Carbon::setTestNow('2026-11-21 12:00:00');

    expect($service->quote(Product::Appointments)->final)->toBe(500.0);
});

it('lowers the price during a running campaign and reports it', function (): void {
    campaign(['profile' => ['fixed', 500]]);

    $quote = app(PricingService::class)->quote(Product::Profile);

    expect($quote->final)->toBe(1500.0)->and($quote->source)->toBe('campaign')->and($quote->label)->toBe('Launch offer')->and($quote->endsAt)->not->toBeNull();
});

it('makes a product free with a free campaign', function (): void {
    campaign(['prescriptions' => ['free', null]]);

    $quote = app(PricingService::class)->quote(Product::Prescriptions);

    expect($quote->final)->toBe(0.0)->and($quote->isFree)->toBeTrue()->and($quote->saved)->toBe(1000.0);
});

it('picks the best single offer without stacking', function (): void {
    BillingPrice::query()->where('product', 'profile')->update(['discount_type' => 'percent', 'discount_value' => 10]);
    campaign(['profile' => ['percent', 25]]);
    campaign(['profile' => ['percent', 15]]);

    $quote = app(PricingService::class)->quote(Product::Profile);

    expect($quote->final)->toBe(1500.0)->and($quote->source)->toBe('campaign');

    BillingPrice::query()->where('product', 'profile')->update(['discount_value' => 40]);

    expect(app(PricingService::class)->quote(Product::Profile)->final)->toBe(1200.0)
        ->and(app(PricingService::class)->quote(Product::Profile)->source)->toBe('discount');
});

it('ignores expired, scheduled and paused campaigns', function (): void {
    campaign(['profile' => ['free', null]], ['starts_at' => now()->subDays(5), 'ends_at' => now()->subDay()]);
    campaign(['profile' => ['free', null]], ['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(5)]);
    campaign(['profile' => ['free', null]], ['is_active' => false]);

    expect(app(PricingService::class)->quote(Product::Profile)->final)->toBe(2000.0);
});

it('never prices below zero or above the base', function (): void {
    campaign(['appointments' => ['fixed', 500]]);

    expect(app(PricingService::class)->quote(Product::Appointments)->final)->toBe(0.0);
});
