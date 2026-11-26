<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\InvitationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationInvitation extends Model
{
    protected $guarded = [];

    protected $hidden = ['token'];

    protected $casts = [
        'status' => InvitationStatus::class,
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @param Builder<OrganizationInvitation> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', InvitationStatus::Pending->value)->where('expires_at', '>', now());
    }

    public function isOpen(): bool
    {
        return $this->status === InvitationStatus::Pending && $this->expires_at->isFuture();
    }
}
