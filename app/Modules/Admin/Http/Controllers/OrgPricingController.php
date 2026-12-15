<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Organizations\Enums\OrgProduct;
use App\Modules\Organizations\Services\OrgPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class OrgPricingController extends Controller
{
    public function __construct(private readonly OrgPricingService $pricing) {}

    public function index(): Response
    {
        return Inertia::render('Admin/OrgPricing/Index', [
            'tiers' => $this->pricing->tiers(),
            'products' => array_map(fn (OrgProduct $product): array => ['value' => $product->value, 'label' => $product->label()], OrgProduct::cases()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = ['tiers' => ['required', 'array']];

        foreach (OrgProduct::cases() as $product) {
            $rules["tiers.{$product->value}"] = ['required', 'array', 'min:1', 'max:10'];
            $rules["tiers.{$product->value}.*.min_seats"] = ['required', 'integer', 'min:1', 'max:100000'];
            $rules["tiers.{$product->value}.*.price_per_seat"] = ['required', 'numeric', 'min:0', 'max:1000000'];
        }

        $this->pricing->saveTiers($request->validate($rules)['tiers']);

        return back()->with('status', 'Seat prices saved.');
    }
}
