<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Models\BillingCampaignItem;
use App\Modules\Organizations\Enums\OrgProduct;
use App\Modules\Organizations\Models\OrganizationSubscription;
use App\Modules\Organizations\Models\OrgPriceTier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seat prices by volume tier, with any running billing campaign for the matching doctor product applied on top.
 */
final class OrgPricingService
{
    /** @return array<string, list<array{min_seats: int, price_per_seat: float}>> */
    public function tiers(): array
    {
        $rows = OrgPriceTier::query()->orderBy('min_seats')->get()->groupBy(fn (OrgPriceTier $tier): string => $tier->product->value);

        $tiers = [];
        foreach (OrgProduct::cases() as $product) {
            $tiers[$product->value] = ($rows->get($product->value) ?? collect())
                ->map(fn (OrgPriceTier $tier): array => ['min_seats' => $tier->min_seats, 'price_per_seat' => $tier->price_per_seat])
                ->values()
                ->all();
        }

        return $tiers;
    }

    /** @param array<string, list<array{min_seats: int|string, price_per_seat: float|string}>> $tiers */
    public function saveTiers(array $tiers): void
    {
        DB::transaction(function () use ($tiers): void {
            foreach (OrgProduct::cases() as $product) {
                $rows = collect($tiers[$product->value] ?? [])->unique(fn (array $row): int => (int) $row['min_seats']);

                if ($rows->isEmpty() || ! $rows->contains(fn (array $row): bool => (int) $row['min_seats'] === 1)) {
                    throw ValidationException::withMessages(["tiers.{$product->value}" => "{$product->label()} needs a price that starts at 1 seat."]);
                }

                OrgPriceTier::query()->where('product', $product->value)->delete();

                foreach ($rows as $row) {
                    OrgPriceTier::query()->create(['product' => $product, 'min_seats' => (int) $row['min_seats'], 'price_per_seat' => round((float) $row['price_per_seat'], 2)]);
                }
            }
        });
    }

    /** Monthly price per seat (one-off for the profile cover) at this many seats. */
    public function perSeat(OrgProduct $product, int $seats): float
    {
        $tier = OrgPriceTier::query()->where('product', $product->value)->where('min_seats', '<=', max(1, $seats))->orderByDesc('min_seats')->value('price_per_seat');
        $price = $tier !== null ? (float) $tier : $product->fallbackPrice();

        $campaign = BillingCampaignItem::query()
            ->where('product', $product->campaignProduct()->value)
            ->whereHas('campaign', fn ($query) => $query->running())
            ->get()
            ->map(fn (BillingCampaignItem $item): float => $item->type->apply($price, $item->value))
            ->min();

        return round(min($price, $campaign ?? $price), 2);
    }

    /**
     * @return array{items: list<array{key: string, label: string, seats: int, months: float|int|null, unit: float, amount: float}>, total: float}
     */
    public function quoteNew(Feature $feature, int $seats, int $months, bool $coversProfileFee): array
    {
        $product = OrgProduct::forFeature($feature);
        $unit = $this->perSeat($product, $seats);
        $items = [['key' => $product->value, 'label' => $product->label(), 'seats' => $seats, 'months' => $months, 'unit' => $unit, 'amount' => round($unit * $seats * $months, 2)]];

        if ($coversProfileFee) {
            $items[] = $this->coverItem($seats, $seats);
        }

        return $this->total($items);
    }

    /** New seats are pro-rated to the subscription's end date, so every seat in the pool ends together. */
    public function quoteAddSeats(OrganizationSubscription $subscription, int $seats): array
    {
        $product = OrgProduct::forFeature($subscription->feature);
        $months = round(max(0, now()->diffInDays($subscription->ends_at, false)) / 30, 2);
        $unit = $this->perSeat($product, $subscription->seats + $seats);
        $items = [['key' => $product->value, 'label' => $product->label().' (added, to '.$subscription->ends_at->format('j M Y').')', 'seats' => $seats, 'months' => $months, 'unit' => $unit, 'amount' => round($unit * $seats * $months, 2)]];

        if ($subscription->covers_profile_fee) {
            $items[] = $this->coverItem($seats, $subscription->seats + $seats);
        }

        return $this->total($items);
    }

    public function quoteExtend(OrganizationSubscription $subscription, int $months): array
    {
        $product = OrgProduct::forFeature($subscription->feature);
        $unit = $this->perSeat($product, $subscription->seats);

        return $this->total([['key' => $product->value, 'label' => $product->label().' (extension)', 'seats' => $subscription->seats, 'months' => $months, 'unit' => $unit, 'amount' => round($unit * $subscription->seats * $months, 2)]]);
    }

    /** @return array{key: string, label: string, seats: int, months: null, unit: float, amount: float} */
    private function coverItem(int $seats, int $tierSeats): array
    {
        $unit = $this->perSeat(OrgProduct::ProfileFeeCover, $tierSeats);

        return ['key' => OrgProduct::ProfileFeeCover->value, 'label' => OrgProduct::ProfileFeeCover->label(), 'seats' => $seats, 'months' => null, 'unit' => $unit, 'amount' => round($unit * $seats, 2)];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array{items: list<array<string, mixed>>, total: float}
     */
    private function total(array $items): array
    {
        return ['items' => $items, 'total' => round(array_sum(array_column($items, 'amount')), 2)];
    }
}
