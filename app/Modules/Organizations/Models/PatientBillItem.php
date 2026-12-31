<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Organizations\Enums\BillItemKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientBillItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'kind' => BillItemKind::class,
        'unit_price' => 'float',
        'amount' => 'float',
    ];

    /** @return HasMany<LabOrder, $this> */
    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class);
    }
}
