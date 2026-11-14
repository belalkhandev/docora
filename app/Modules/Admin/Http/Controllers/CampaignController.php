<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Billing\Enums\DiscountType;
use App\Modules\Billing\Enums\Product;
use App\Modules\Billing\Models\BillingCampaign;
use App\Modules\Billing\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class CampaignController extends Controller
{
    public function __construct(private readonly PricingService $pricing) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Campaigns/Index', [
            'campaigns' => $this->pricing->campaigns()->map(fn (BillingCampaign $campaign): array => $this->row($campaign))->all(),
            'quotes' => $this->pricing->quotes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pricing->saveCampaign(null, $this->validated($request));

        return back()->with('status', 'Campaign created.');
    }

    public function update(int $id, Request $request): RedirectResponse
    {
        $campaign = BillingCampaign::query()->findOrFail($id);

        $this->pricing->saveCampaign($campaign, $this->validated($request));

        return back()->with('status', 'Campaign updated.');
    }

    public function active(int $id, Request $request): RedirectResponse
    {
        $data = $request->validate(['active' => ['required', 'boolean']]);

        $this->pricing->setCampaignActive(BillingCampaign::query()->findOrFail($id), (bool) $data['active']);

        return back()->with('status', $data['active'] ? 'Campaign resumed.' : 'Campaign paused.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->pricing->deleteCampaign(BillingCampaign::query()->findOrFail($id));

        return back()->with('status', 'Campaign deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product' => ['required', Rule::enum(Product::class), 'distinct'],
            'items.*.type' => ['required', Rule::enum(DiscountType::class)],
            'items.*.value' => ['required_if:items.*.type,percent,fixed', 'nullable', 'numeric', 'gt:0'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $prices = $this->pricing->prices();

            foreach ((array) $request->input('items', []) as $index => $item) {
                $value = (float) ($item['value'] ?? 0);

                if (($item['type'] ?? null) === 'percent' && $value > 100) {
                    $validator->errors()->add("items.$index.value", 'A percent discount cannot be more than 100.');
                }

                $price = $prices[$item['product'] ?? ''] ?? null;

                if (($item['type'] ?? null) === 'fixed' && $price !== null && $value > $price->amount) {
                    $validator->errors()->add("items.$index.value", 'A fixed discount cannot be more than the price.');
                }
            }
        });

        return $validator->validate();
    }

    /** @return array<string, mixed> */
    private function row(BillingCampaign $campaign): array
    {
        return [
            'id' => $campaign->id,
            'name' => $campaign->name,
            'description' => $campaign->description,
            'starts_at' => $campaign->starts_at->toIso8601String(),
            'ends_at' => $campaign->ends_at->toIso8601String(),
            'is_active' => $campaign->is_active,
            'status' => $campaign->status(),
            'items' => $campaign->items->map(fn ($item): array => ['product' => $item->product->value, 'type' => $item->type->value, 'value' => $item->value])->all(),
        ];
    }
}
