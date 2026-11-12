<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\DiscountType;
use App\Modules\Billing\Enums\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingCampaignItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'product' => Product::class,
        'type' => DiscountType::class,
        'value' => 'float',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(BillingCampaign::class, 'billing_campaign_id');
    }
}
