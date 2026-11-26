<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * The one read interface other modules use for organization data about a doctor.
 */
final class OrganizationDirectory
{
    /** @return list<int> */
    public function activeOrgIdsFor(int $doctorId): array
    {
        return Cache::remember($this->key($doctorId), now()->addHour(), fn (): array => OrganizationDoctor::query()
            ->where('doctor_id', $doctorId)
            ->where('status', MembershipStatus::Active->value)
            ->whereHas('organization', fn ($query) => $query->where('status', OrganizationStatus::Active->value))
            ->orderBy('organization_id')
            ->pluck('organization_id')
            ->map(fn ($id): int => (int) $id)
            ->all());
    }

    /**
     * Organizations whose medicines this doctor sees in prescriptions: active membership, catalog switched on,
     * an active organization of a type that keeps medicines.
     *
     * @return list<int>
     */
    public function catalogOrgIdsFor(int $doctorId): array
    {
        if (! config('b2b.enabled')) {
            return [];
        }

        $types = array_map(fn (OrganizationType $type): string => $type->value, array_filter(OrganizationType::cases(), fn (OrganizationType $type): bool => $type->can(OrgCapability::Medicines)));

        return Cache::remember($this->key($doctorId).'.catalog', now()->addHour(), fn (): array => OrganizationDoctor::query()
            ->where('doctor_id', $doctorId)
            ->where('status', MembershipStatus::Active->value)
            ->where('catalog_enabled', true)
            ->whereHas('organization', fn ($query) => $query->where('status', OrganizationStatus::Active->value)->whereIn('type', $types))
            ->orderBy('organization_id')
            ->pluck('organization_id')
            ->map(fn ($id): int => (int) $id)
            ->all());
    }

    /**
     * @param  list<int>  $organizationIds
     * @return array<int, string>
     */
    public function names(array $organizationIds): array
    {
        return $organizationIds === [] ? [] : Organization::query()->whereIn('id', $organizationIds)->pluck('name', 'id')->all();
    }

    /**
     * Doctors who currently see this organization's medicines.
     *
     * @return list<int>
     */
    public function catalogDoctorIds(int $organizationId): array
    {
        return OrganizationDoctor::query()
            ->where('organization_id', $organizationId)
            ->where('status', MembershipStatus::Active->value)
            ->where('catalog_enabled', true)
            ->pluck('doctor_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function forget(int $doctorId): void
    {
        Cache::forget($this->key($doctorId));
        Cache::forget($this->key($doctorId).'.catalog');
    }

    public function forgetOrganization(int $organizationId): void
    {
        OrganizationDoctor::query()->where('organization_id', $organizationId)->pluck('doctor_id')
            ->each(fn ($doctorId) => $this->forget((int) $doctorId));
    }

    /**
     * Open invitations addressed to this doctor, by doctor id or, before they are linked, by phone.
     *
     * @return Builder<OrganizationInvitation>
     */
    public function openInvitationsFor(Doctor $doctor): Builder
    {
        $phones = $doctor->phone ? PhoneNumber::variants((string) $doctor->phone) : [];

        return OrganizationInvitation::query()
            ->open()
            ->whereHas('organization', fn ($query) => $query->where('status', OrganizationStatus::Active->value))
            ->where(fn ($query) => $query->where('doctor_id', $doctor->id)
                ->when($phones !== [], fn ($inner) => $inner->orWhere(fn ($unlinked) => $unlinked->whereNull('doctor_id')->whereIn('phone', $phones))));
    }

    public function openInvitationCount(Doctor $doctor): int
    {
        return $this->openInvitationsFor($doctor)->count();
    }

    private function key(int $doctorId): string
    {
        return "b2b.doctor.{$doctorId}.orgs";
    }
}
