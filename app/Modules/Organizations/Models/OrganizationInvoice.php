<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Billing\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationInvoice extends Model
{
    protected $guarded = [];

    protected $casts = [
        'items' => 'array',
        'meta' => 'array',
        'status' => InvoiceStatus::class,
        'total' => 'float',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
