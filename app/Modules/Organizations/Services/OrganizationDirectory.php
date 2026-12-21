<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Billing\Enums\Feature;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use Carbon\CarbonImmutable;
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
        return $this->sharingOrgIds($doctorId, OrgCapability::Medicines, '.catalog');
    }

    /**
     * Organizations whose own investigations, diagnoses, advice and other lists this doctor sees while writing.
     *
     * @return list<int>
     */
    public function termOrgIdsFor(int $doctorId): array
    {
        return $this->sharingOrgIds($doctorId, OrgCapability::Terms, '.terms');
    }

    /** @return list<int> */
    private function sharingOrgIds(int $doctorId, OrgCapability $capability, string $suffix): array
    {
        $types = $this->typesWith($capability);

        return Cache::remember($this->key($doctorId).$suffix, now()->addHour(), fn (): array => OrganizationDoctor::query()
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

    public function priorityCatalogOrgIds(array $organizationIds): array
    {
        return $organizationIds === [] ? [] : Organization::query()
            ->whereIn('id', $organizationIds)
            ->whereIn('type', $this->typesWith(OrgCapability::CatalogPriority))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function typesWith(OrgCapability $capability): array
    {
        return array_values(array_map(
            fn (OrganizationType $type): string => $type->value,
            array_filter(OrganizationType::cases(), fn (OrganizationType $type): bool => $type->can($capability)),
        ));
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

    /**
     * The seat that gives this doctor the latest end date for a feature. A prescriptions seat also covers appointments.
     * Grace is applied by DoctorAccess, the same way as for the doctor's own date.
     *
     * @return array{until: CarbonImmutable, organization: string, covers_profile_fee: bool}|null
     */
    public function seatFor(int $doctorId, Feature $feature): ?array
    {
        $best = null;

        foreach ($this->seats($doctorId) as $seat) {
            if (! in_array($feature->value, $this->featuresCoveredBy($seat['feature']), true)) {
                continue;
            }

            $until = CarbonImmutable::parse($seat['ends_at']);

            if ($best === null || $until->greaterThan($best['until'])) {
                $best = ['until' => $until, 'organization' => $seat['organization'], 'covers_profile_fee' => $seat['covers_profile_fee']];
            }
        }

        return $best;
    }

    /** Whether a seat that still counts pays this doctor's profile fee. */
    public function coversProfileFee(int $doctorId): ?string
    {
        $grace = (int) config('billing.grace_days');

        foreach ($this->seats($doctorId) as $seat) {
            if ($seat['covers_profile_fee'] && CarbonImmutable::parse($seat['ends_at'])->addDays($grace)->isFuture()) {
                return $seat['organization'];
            }
        }

        return null;
    }

    /**
     * Doctors whose seat for this feature still counts, for the nightly expiry run.
     *
     * @return list<int>
     */
    public function doctorIdsWithActiveSeat(Feature $feature): array
    {
        $features = $feature === Feature::Appointments ? [Feature::Appointments->value, Feature::Prescriptions->value] : [$feature->value];

        return OrganizationDoctor::query()
            ->join('organization_subscriptions as s', 's.id', '=', 'organization_doctor.subscription_id')
            ->join('organizations as o', 'o.id', '=', 'organization_doctor.organization_id')
            ->where('organization_doctor.status', MembershipStatus::Active->value)
            ->where('o.status', OrganizationStatus::Active->value)
            ->whereIn('o.type', $this->typesWith(OrgCapability::Seats))
            ->whereIn('s.feature', $features)
            ->where('s.ends_at', '>', now()->subDays((int) config('billing.grace_days')))
            ->distinct()
            ->pluck('organization_doctor.doctor_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Letterheads a doctor chose for their chambers: chamber id => letterhead. Only active memberships of active
     * organizations count, so leaving puts the doctor's own header back at once.
     *
     * @return array<int, array<string, mixed>>
     */
    public function letterheadsFor(int $doctorId): array
    {
        $letterheads = [];

        OrganizationDoctor::query()
            ->with('organization')
            ->where('doctor_id', $doctorId)
            ->where('status', MembershipStatus::Active->value)
            ->whereNotNull('letterhead_chambers')
            ->whereHas('organization', fn ($query) => $query->where('status', OrganizationStatus::Active->value))
            ->get()
            ->each(function (OrganizationDoctor $membership) use (&$letterheads): void {
                $letterhead = $membership->organization->letterhead();

                if ($letterhead === null) {
                    return;
                }

                foreach ($membership->letterhead_chambers ?? [] as $chamberId) {
                    $letterheads[(int) $chamberId] = $letterhead;
                }
            });

        return $letterheads;
    }

    public function forget(int $doctorId): void
    {
        Cache::forget($this->key($doctorId));
        Cache::forget($this->key($doctorId).'.catalog');
        Cache::forget($this->key($doctorId).'.terms');
        Cache::forget($this->key($doctorId).'.seats');
    }

    /** @return list<array{feature: string, ends_at: string, covers_profile_fee: bool, organization: string}> */
    private function seats(int $doctorId): array
    {
        return Cache::remember($this->key($doctorId).'.seats', now()->addHour(), fn (): array => OrganizationDoctor::query()
            ->join('organization_subscriptions as s', 's.id', '=', 'organization_doctor.subscription_id')
            ->join('organizations as o', 'o.id', '=', 'organization_doctor.organization_id')
            ->where('organization_doctor.doctor_id', $doctorId)
            ->where('organization_doctor.status', MembershipStatus::Active->value)
            ->where('o.status', OrganizationStatus::Active->value)
            ->whereIn('o.type', $this->typesWith(OrgCapability::Seats))
            ->get(['s.feature', 's.ends_at', 's.covers_profile_fee', 'o.name'])
            ->map(fn ($row): array => [
                'feature' => (string) $row->getAttribute('feature'),
                'ends_at' => CarbonImmutable::parse($row->getAttribute('ends_at'))->toIso8601String(),
                'covers_profile_fee' => (bool) $row->getAttribute('covers_profile_fee'),
                'organization' => (string) $row->getAttribute('name'),
            ])
            ->all());
    }

    /** @return list<string> */
    private function featuresCoveredBy(string $feature): array
    {
        return $feature === Feature::Prescriptions->value ? [Feature::Prescriptions->value, Feature::Appointments->value] : [$feature];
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
