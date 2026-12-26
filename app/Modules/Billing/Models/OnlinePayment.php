<?php

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\OnlinePaymentPurpose;
use App\Modules\Billing\Enums\OnlinePaymentStatus;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlinePayment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'items' => 'array',
        'meta' => 'array',
        'purpose' => OnlinePaymentPurpose::class,
        'status' => OnlinePaymentStatus::class,
        'amount' => 'float',
        'checked_at' => 'datetime',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(DoctorInvoice::class, 'doctor_invoice_id');
    }
}
