<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\InvoiceStatus;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorInvoice extends Model
{
    protected $guarded = [];

    protected $casts = [
        'items' => 'array',
        'status' => InvoiceStatus::class,
        'total' => 'float',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
