<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientBillPayment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_refund' => 'boolean',
        'method' => PatientPaymentMethod::class,
        'amount' => 'float',
    ];

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
