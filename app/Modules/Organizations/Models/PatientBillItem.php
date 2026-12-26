<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Organizations\Enums\BillItemKind;
use Illuminate\Database\Eloquent\Model;

class PatientBillItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'kind' => BillItemKind::class,
        'unit_price' => 'float',
        'amount' => 'float',
    ];
}
