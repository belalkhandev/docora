<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Organizations\Enums\BillItemKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PatientBillItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'kind' => BillItemKind::class,
        'unit_price' => 'float',
        'amount' => 'float',
    ];

    /** @return HasOne<LabOrder, $this> */
    public function labOrder(): HasOne
    {
        return $this->hasOne(LabOrder::class);
    }
}
