<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingCampaign extends Model
{
    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(BillingCampaignItem::class);
    }

    public function status(?CarbonInterface $at = null): string
    {
        $at ??= now();

        return match (true) {
            ! $this->is_active => 'paused',
            $at->lt($this->starts_at) => 'scheduled',
            $at->gt($this->ends_at) => 'ended',
            default => 'running',
        };
    }

    /** @param Builder<BillingCampaign> $query */
    public function scopeRunning(Builder $query, ?CarbonInterface $at = null): void
    {
        $at ??= now();

        $query->where('is_active', true)->where('starts_at', '<=', $at)->where('ends_at', '>=', $at);
    }
}
