<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\DiscountType;
use App\Modules\Billing\Enums\Product;
use Illuminate\Database\Eloquent\Model;

class BillingPrice extends Model
{
    protected $guarded = [];

    protected $casts = [
        'product' => Product::class,
        'amount' => 'float',
        'discount_type' => DiscountType::class,
        'discount_value' => 'float',
        'discount_starts_at' => 'datetime',
        'discount_ends_at' => 'datetime',
    ];
}
