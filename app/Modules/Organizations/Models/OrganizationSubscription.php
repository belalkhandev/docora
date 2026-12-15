<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Billing\Enums\Feature;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationSubscription extends Model
{
    protected $guarded = [];

    protected $casts = [
        'feature' => Feature::class,
        'seats' => 'integer',
        'covers_profile_fee' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<OrganizationDoctor, $this> */
    public function holders(): HasMany
    {
        return $this->hasMany(OrganizationDoctor::class, 'subscription_id');
    }

    public function isRunning(): bool
    {
        return $this->ends_at->isFuture();
    }

    public function counts(): bool
    {
        return $this->ends_at->copy()->addDays((int) config('billing.grace_days'))->isFuture();
    }
}
