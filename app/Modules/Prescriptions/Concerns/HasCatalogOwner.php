<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Concerns;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A list item belongs to one doctor, one organization, or to everyone when both are empty. The added_by columns
 * remember who wrote an item that an administrator later opened to everyone.
 */
trait HasCatalogOwner
{
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function addedByDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'added_by_doctor_id');
    }

    public function addedByOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'added_by_organization_id');
    }

    public function scopeOwnedBy(Builder $query, string $owner): Builder
    {
        return match ($owner) {
            'doctor' => $query->whereNotNull('doctor_id'),
            'organization' => $query->whereNotNull('organization_id'),
            'everyone' => $query->whereNull('doctor_id')->whereNull('organization_id'),
            default => $query,
        };
    }

    /** What an organization added itself, including items now open to everyone. */
    public function scopeFromOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('organization_id', $organizationId)->orWhere('added_by_organization_id', $organizationId));
    }

    public function isForEveryone(): bool
    {
        return $this->doctor_id === null && $this->organization_id === null;
    }

    public function openToEveryone(): void
    {
        $this->forceFill([
            'added_by_doctor_id' => $this->doctor_id,
            'added_by_organization_id' => $this->organization_id,
            'doctor_id' => null,
            'organization_id' => null,
            'is_sanitized' => true,
        ])->save();
    }

    /** @return array{type: string, name: string|null, for_everyone: bool} */
    public function ownership(): array
    {
        $organization = $this->organization ?? $this->addedByOrganization;
        $doctor = $this->doctor ?? $this->addedByDoctor;

        return [
            'type' => match (true) {
                $organization !== null => 'organization',
                $doctor !== null => 'doctor',
                default => 'docora',
            },
            'name' => $organization->name ?? $doctor?->fullName(),
            'for_everyone' => $this->isForEveryone(),
        ];
    }
}
