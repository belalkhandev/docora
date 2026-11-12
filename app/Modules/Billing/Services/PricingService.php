<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Data\PriceQuote;
use App\Modules\Billing\Enums\DiscountType;
use App\Modules\Billing\Enums\Product;
use App\Modules\Billing\Models\BillingCampaign;
use App\Modules\Billing\Models\BillingCampaignItem;
use App\Modules\Billing\Models\BillingPrice;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class PricingService
{
    /** @return array<string, BillingPrice> */
    public function prices(): array
    {
        $rows = BillingPrice::query()->get()->keyBy(fn (BillingPrice $row): string => $row->product->value);

        $prices = [];

        foreach (Product::cases() as $product) {
            $prices[$product->value] = $rows->get($product->value) ?? $this->fallback($product);
        }

        return $prices;
    }

    public function quote(Product $product, ?CarbonInterface $at = null): PriceQuote
    {
        $at ??= now();
        $price = $this->prices()[$product->value];
        $base = $price->amount;
        $best = ['final' => $base, 'source' => 'none', 'label' => null, 'endsAt' => null];

        foreach ($this->candidates($product, $price, $at) as $candidate) {
            $final = $candidate['type']->apply($base, $candidate['value']);

            if ($final < $best['final']) {
                $best = ['final' => $final, 'source' => $candidate['source'], 'label' => $candidate['label'], 'endsAt' => $candidate['endsAt']];
            }
        }

        return new PriceQuote(
            product: $product->value,
            term: $price->term,
            base: $base,
            final: $best['final'],
            saved: round($base - $best['final'], 2),
            source: $best['source'],
            label: $best['label'],
            endsAt: $best['endsAt'],
            isFree: $best['source'] !== 'none' && $best['final'] <= 0.0,
        );
    }

    /** @return array<string, array<string, mixed>> */
    public function quotes(?CarbonInterface $at = null): array
    {
        $quotes = [];

        foreach (Product::cases() as $product) {
            $quotes[$product->value] = $this->quote($product, $at)->toArray();
        }

        return $quotes;
    }

    /** @param array<string, array<string, mixed>> $data */
    public function savePrices(array $data): void
    {
        DB::transaction(function () use ($data): void {
            foreach (Product::cases() as $product) {
                $row = $data[$product->value] ?? null;

                if ($row === null) {
                    continue;
                }

                $type = ($row['discount_type'] ?? null) ?: null;

                BillingPrice::query()->updateOrCreate(['product' => $product->value], [
                    'amount' => round((float) $row['amount'], 2),
                    'term' => $row['term'],
                    'discount_type' => $type,
                    'discount_value' => $type === null || $type === DiscountType::Free->value ? null : round((float) $row['discount_value'], 2),
                    'discount_starts_at' => $type === null ? null : ($row['discount_starts_at'] ?? null),
                    'discount_ends_at' => $type === null ? null : ($row['discount_ends_at'] ?? null),
                ]);
            }
        });
    }

    /** @return Collection<int, BillingCampaign> */
    public function campaigns(): Collection
    {
        return BillingCampaign::query()->with('items')->orderByDesc('starts_at')->orderByDesc('id')->get();
    }

    /** @param array<string, mixed> $data */
    public function saveCampaign(?BillingCampaign $campaign, array $data): BillingCampaign
    {
        return DB::transaction(function () use ($campaign, $data): BillingCampaign {
            $attributes = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            if ($campaign === null) {
                $campaign = BillingCampaign::query()->create($attributes);
            } else {
                $campaign->update($attributes);
                $campaign->items()->delete();
            }

            foreach ($data['items'] as $item) {
                $free = $item['type'] === DiscountType::Free->value;

                BillingCampaignItem::query()->create([
                    'billing_campaign_id' => $campaign->id,
                    'product' => $item['product'],
                    'type' => $item['type'],
                    'value' => $free ? null : round((float) $item['value'], 2),
                ]);
            }

            return $campaign;
        });
    }

    public function setCampaignActive(BillingCampaign $campaign, bool $active): void
    {
        $campaign->update(['is_active' => $active]);
    }

    public function deleteCampaign(BillingCampaign $campaign): void
    {
        $campaign->delete();
    }

    /** @return list<array{type: DiscountType, value: ?float, source: string, label: ?string, endsAt: ?string}> */
    private function candidates(Product $product, BillingPrice $price, CarbonInterface $at): array
    {
        $candidates = [];

        if ($price->discount_type !== null && $this->withinWindow($price, $at)) {
            $candidates[] = [
                'type' => $price->discount_type,
                'value' => $price->discount_value,
                'source' => 'discount',
                'label' => null,
                'endsAt' => $price->discount_ends_at?->toIso8601String(),
            ];
        }

        $items = BillingCampaignItem::query()
            ->with('campaign')
            ->where('product', $product->value)
            ->whereHas('campaign', fn ($query) => $query->running($at))
            ->get();

        foreach ($items as $item) {
            $candidates[] = [
                'type' => $item->type,
                'value' => $item->value,
                'source' => 'campaign',
                'label' => $item->campaign->name,
                'endsAt' => $item->campaign->ends_at->toIso8601String(),
            ];
        }

        return $candidates;
    }

    private function withinWindow(BillingPrice $price, CarbonInterface $at): bool
    {
        return ($price->discount_starts_at === null || $at->gte($price->discount_starts_at))
            && ($price->discount_ends_at === null || $at->lte($price->discount_ends_at));
    }

    private function fallback(Product $product): BillingPrice
    {
        $amount = match ($product) {
            Product::Profile => config('billing.profile_fee'),
            Product::Appointments => config('billing.appointments_monthly'),
            Product::Prescriptions => config('billing.prescriptions_monthly'),
        };

        return new BillingPrice(['product' => $product, 'amount' => (float) $amount, 'term' => $product->defaultTerm()]);
    }
}
