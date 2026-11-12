<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Billing\Enums\DiscountType;
use App\Modules\Billing\Enums\Product;
use App\Modules\Billing\Models\BillingPrice;
use App\Modules\Billing\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PricingController extends Controller
{
    public function __construct(private readonly PricingService $pricing) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Pricing/Index', [
            'prices' => collect($this->pricing->prices())->map(fn (BillingPrice $price): array => $this->row($price))->values()->all(),
            'quotes' => $this->pricing->quotes(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (Product::cases() as $product) {
            $key = 'prices.'.$product->value;
            $rules += [
                "$key.amount" => ['required', 'numeric', 'min:0', 'max:1000000'],
                "$key.term" => ['required', Rule::in($product->allowedTerms())],
                "$key.discount_type" => ['nullable', Rule::enum(DiscountType::class)],
                "$key.discount_value" => ["required_if:$key.discount_type,percent,fixed", 'nullable', 'numeric', 'gt:0'],
                "$key.discount_starts_at" => ['nullable', 'date'],
                "$key.discount_ends_at" => ['nullable', 'date', "after:$key.discount_starts_at"],
            ];
        }

        $validator = Validator::make($request->all(), ['prices' => ['required', 'array']] + $rules);

        $validator->after(function ($validator) use ($request): void {
            foreach (Product::cases() as $product) {
                $row = $request->input('prices.'.$product->value, []);
                $type = $row['discount_type'] ?? null;
                $value = (float) ($row['discount_value'] ?? 0);

                if ($type === 'percent' && $value > 100) {
                    $validator->errors()->add("prices.{$product->value}.discount_value", 'A percent discount cannot be more than 100.');
                }

                if ($type === 'fixed' && $value > (float) ($row['amount'] ?? 0)) {
                    $validator->errors()->add("prices.{$product->value}.discount_value", 'A fixed discount cannot be more than the price.');
                }
            }
        });

        $this->pricing->savePrices($validator->validate()['prices']);

        return back()->with('status', 'Pricing saved.');
    }

    /** @return array<string, mixed> */
    private function row(BillingPrice $price): array
    {
        return [
            'product' => $price->product->value,
            'label' => $price->product->label(),
            'amount' => $price->amount,
            'term' => $price->term,
            'terms' => $price->product->allowedTerms(),
            'discount_type' => $price->discount_type?->value,
            'discount_value' => $price->discount_value,
            'discount_starts_at' => $price->discount_starts_at?->toIso8601String(),
            'discount_ends_at' => $price->discount_ends_at?->toIso8601String(),
        ];
    }
}
