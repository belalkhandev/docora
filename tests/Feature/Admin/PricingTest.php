<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Models\BillingCampaign;
use App\Modules\Billing\Models\BillingPrice;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->admin = User::factory()->role(UserRole::Admin)->create();
});

function priceBody(array $overrides = []): array
{
    $row = ['discount_type' => null, 'discount_value' => null, 'discount_starts_at' => null, 'discount_ends_at' => null];

    return ['prices' => array_replace_recursive([
        'profile' => ['amount' => 2000, 'term' => 'lifetime', ...$row],
        'appointments' => ['amount' => 500, 'term' => 'monthly', ...$row],
        'prescriptions' => ['amount' => 1000, 'term' => 'monthly', ...$row],
    ], $overrides)];
}

function campaignBody(array $overrides = []): array
{
    return [
        'name' => 'Eid offer',
        'description' => 'Eid special',
        'starts_at' => now()->subDay()->format('Y-m-d H:i'),
        'ends_at' => now()->addDays(10)->format('Y-m-d H:i'),
        'is_active' => true,
        'items' => [['product' => 'profile', 'type' => 'percent', 'value' => 50]],
        ...$overrides,
    ];
}

it('keeps pricing and campaigns for admins only', function (): void {
    foreach (['/admin/pricing', '/admin/campaigns'] as $path) {
        $this->get($path)->assertRedirect(route('login'));
    }

    foreach (['/admin/pricing', '/admin/campaigns'] as $path) {
        $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    }

    foreach (['/admin/pricing', '/admin/campaigns'] as $path) {
        $this->actingAs($this->admin)->get($path)->assertOk();
    }
});

it('shows the seeded prices on the pricing page', function (): void {
    $this->actingAs($this->admin)->get('/admin/pricing')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Pricing/Index')
        ->has('prices', 3)
        ->where('prices.0.product', 'profile')
        ->where('prices.0.amount', 2000)
        ->where('prices.0.terms', ['lifetime', 'yearly'])
        ->where('quotes.appointments.final', 500));
});

it('saves prices, the profile term and a standing discount', function (): void {
    $body = priceBody([
        'profile' => ['amount' => 2500, 'term' => 'yearly'],
        'appointments' => ['discount_type' => 'percent', 'discount_value' => 20, 'discount_starts_at' => '2026-12-01 00:00', 'discount_ends_at' => '2026-12-31 00:00'],
    ]);

    $this->actingAs($this->admin)->put('/admin/pricing', $body)->assertRedirect();

    $profile = BillingPrice::query()->where('product', 'profile')->first();
    $appointments = BillingPrice::query()->where('product', 'appointments')->first();

    expect($profile->amount)->toBe(2500.0)->and($profile->term)->toBe('yearly')
        ->and($appointments->discount_type->value)->toBe('percent')
        ->and($appointments->discount_value)->toBe(20.0);
});

it('rejects invalid pricing input', function (): void {
    $this->actingAs($this->admin)->putJson('/admin/pricing', priceBody(['appointments' => ['term' => 'yearly']]))->assertJsonValidationErrors('prices.appointments.term');
    $this->actingAs($this->admin)->putJson('/admin/pricing', priceBody(['prescriptions' => ['discount_type' => 'percent', 'discount_value' => 120]]))->assertJsonValidationErrors('prices.prescriptions.discount_value');
    $this->actingAs($this->admin)->putJson('/admin/pricing', priceBody(['profile' => ['discount_type' => 'fixed', 'discount_value' => 5000]]))->assertJsonValidationErrors('prices.profile.discount_value');
    $this->actingAs($this->admin)->putJson('/admin/pricing', priceBody(['profile' => ['discount_type' => 'fixed']]))->assertJsonValidationErrors('prices.profile.discount_value');
    $this->actingAs($this->admin)->putJson('/admin/pricing', priceBody(['profile' => ['discount_type' => 'free', 'discount_starts_at' => '2026-12-10 00:00', 'discount_ends_at' => '2026-12-01 00:00']]))->assertJsonValidationErrors('prices.profile.discount_ends_at');
});

it('creates, updates, pauses and deletes a campaign', function (): void {
    $this->actingAs($this->admin)->postJson('/admin/campaigns', campaignBody())->assertRedirect();

    $campaign = BillingCampaign::query()->with('items')->firstOrFail();

    expect($campaign->name)->toBe('Eid offer')->and($campaign->items)->toHaveCount(1)->and($campaign->status())->toBe('running');

    $update = campaignBody(['name' => 'Eid free', 'items' => [
        ['product' => 'profile', 'type' => 'free', 'value' => null],
        ['product' => 'appointments', 'type' => 'fixed', 'value' => 200],
    ]]);

    $this->actingAs($this->admin)->putJson("/admin/campaigns/{$campaign->id}", $update)->assertRedirect();

    $campaign->refresh()->load('items');

    expect($campaign->name)->toBe('Eid free')->and($campaign->items)->toHaveCount(2);

    $this->actingAs($this->admin)->patchJson("/admin/campaigns/{$campaign->id}/active", ['active' => false])->assertRedirect();

    expect($campaign->refresh()->status())->toBe('paused');

    $this->actingAs($this->admin)->deleteJson("/admin/campaigns/{$campaign->id}")->assertRedirect();

    expect(BillingCampaign::query()->count())->toBe(0);
});

it('lists campaigns with their status and live quotes', function (): void {
    $this->actingAs($this->admin)->postJson('/admin/campaigns', campaignBody())->assertRedirect();

    $this->actingAs($this->admin)->get('/admin/campaigns')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Campaigns/Index')
        ->has('campaigns', 1)
        ->where('campaigns.0.status', 'running')
        ->where('campaigns.0.items.0.product', 'profile')
        ->where('quotes.profile.final', 1000)
        ->where('quotes.profile.source', 'campaign'));
});

it('rejects invalid campaigns', function (): void {
    $this->actingAs($this->admin)->postJson('/admin/campaigns', campaignBody(['ends_at' => now()->subDays(3)->format('Y-m-d H:i')]))->assertJsonValidationErrors('ends_at');
    $this->actingAs($this->admin)->postJson('/admin/campaigns', campaignBody(['items' => []]))->assertJsonValidationErrors('items');
    $this->actingAs($this->admin)->postJson('/admin/campaigns', campaignBody(['items' => [
        ['product' => 'profile', 'type' => 'free', 'value' => null],
        ['product' => 'profile', 'type' => 'percent', 'value' => 10],
    ]]))->assertJsonValidationErrors('items.0.product');
    $this->actingAs($this->admin)->postJson('/admin/campaigns', campaignBody(['items' => [['product' => 'profile', 'type' => 'percent', 'value' => 150]]]))->assertJsonValidationErrors('items.0.value');
    $this->actingAs($this->admin)->postJson('/admin/campaigns', campaignBody(['items' => [['product' => 'appointments', 'type' => 'fixed', 'value' => 900]]]))->assertJsonValidationErrors('items.0.value');

    expect(BillingCampaign::query()->count())->toBe(0);
});
