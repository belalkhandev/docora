<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Organizations\Enums\OrgProduct;
use Illuminate\Database\Eloquent\Model;

class OrgPriceTier extends Model
{
    protected $guarded = [];

    protected $casts = ['product' => OrgProduct::class, 'min_seats' => 'integer', 'price_per_seat' => 'float'];
}
