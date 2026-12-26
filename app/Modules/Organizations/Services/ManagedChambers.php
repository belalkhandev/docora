<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The chambers whose appointments an organization runs: the ones it added for a member doctor and the ones the doctor
 * handed over, as long as the doctor keeps appointment management switched on.
 */
final readonly class ManagedChambers
{
    public function __construct(private DoctorAccess $access) {}

    /** @return Collection<int, Chamber> */
    public function forOrganization(OrgScope $scope): Collection
    {
        return $this->of($scope->organization);
    }

    /** @return Collection<int, Chamber> */
    public function of(Organization $organization): Collection
    {
        if (! $organization->isActive()) {
            return new Collection;
        }

        $memberships = $this->memberships()->where('organization_id', $organization->id)->with('doctor')->get()
            ->filter(fn (OrganizationDoctor $membership): bool => $this->access->has($membership->doctor, Feature::Appointments));

        return $this->chambersOf($memberships)->with(['doctor:id,title,first_name,last_name', 'area.city', 'hospital:id,slug,name,name_bn'])->orderBy('doctor_id')->orderBy('position')->get();
    }

    /** @return list<int> */
    public function ids(OrgScope $scope): array
    {
        return $this->forOrganization($scope)->modelKeys();
    }

    /** The organization that runs a chamber's appointments, and so pays for their SMS. */
    public function organizationFor(int $chamberId): ?Organization
    {
        $chamber = Chamber::query()->find($chamberId, ['id', 'doctor_id', 'organization_id']);

        if ($chamber === null) {
            return null;
        }

        return $this->memberships()->where('doctor_id', $chamber->doctor_id)->with('organization')->get()
            ->first(fn (OrganizationDoctor $membership): bool => $this->covers($membership, $chamber)
                && $membership->organization->status === OrganizationStatus::Active
                && $membership->organization->type->can(OrgCapability::Appointments))?->organization;
    }

    /** The one organization that runs every active chamber of a doctor, leaving the doctor no SMS of their own to manage. */
    public function managerOf(int $doctorId): ?Organization
    {
        if ($this->memberships()->where('doctor_id', $doctorId)->doesntExist()) {
            return null;
        }

        $managers = Chamber::query()->where('doctor_id', $doctorId)->where('is_active', true)->pluck('id')->map(fn ($id): ?Organization => $this->organizationFor((int) $id))->all();

        return count(array_unique(array_map(fn (?Organization $organization): ?int => $organization?->id, $managers))) === 1 ? $managers[0] : null;
    }

    /** @return list<array{chamber: string, organization: string}> */
    public function runForDoctor(int $doctorId): array
    {
        return Chamber::query()->where('doctor_id', $doctorId)->where('is_active', true)->orderBy('position')->get(['id', 'name'])
            ->map(fn (Chamber $chamber): array => ['chamber' => $chamber->name, 'organization' => (string) $this->organizationFor($chamber->id)?->name])
            ->filter(fn (array $row): bool => $row['organization'] !== '')->values()->all();
    }

    public function scopeForChamber(OrgScope $scope, int $chamberId): DoctorScope
    {
        $chambers = $this->forOrganization($scope);
        $chamber = $chambers->find($chamberId);

        if ($chamber === null) {
            throw ValidationException::withMessages(['chamber_id' => __('organizations::messages.chamber_not_managed')]);
        }

        return $this->scope($scope, $chamber->doctor_id, $chambers);
    }

    public function scopeForAppointment(OrgScope $scope, int $appointmentId): DoctorScope
    {
        $chambers = $this->forOrganization($scope);
        $doctorId = Appointment::query()->whereIn('chamber_id', $chambers->modelKeys())->findOrFail($appointmentId, ['id', 'doctor_id'])->doctor_id;

        return $this->scope($scope, $doctorId, $chambers);
    }

    /** @param  list<int>  $chamberIds */
    public function share(OrganizationDoctor $membership, bool $enabled, array $chamberIds): void
    {
        $owned = Chamber::query()
            ->where('doctor_id', $membership->doctor_id)
            ->whereNull('organization_id')
            ->whereIn('id', $chamberIds)
            ->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

        OrganizationDoctor::query()->where('doctor_id', $membership->doctor_id)->whereKeyNot($membership->id)->whereNotNull('appointment_chambers')->lockForUpdate()->get()
            ->each(fn (OrganizationDoctor $other) => $other->update(['appointment_chambers' => array_values(array_diff($other->appointment_chambers ?? [], $enabled ? $owned : [])) ?: null]));

        $membership->update(['appointments_enabled' => $enabled, 'appointment_chambers' => $enabled ? ($owned ?: null) : null]);
    }

    /** Why the organization cannot take appointments for a member yet, or null when it can. */
    public function blocker(OrganizationDoctor $membership): ?string
    {
        return match (true) {
            ! $membership->appointments_enabled => 'consent',
            ! $this->access->has($membership->doctor, Feature::Appointments) => $membership->doctor->status->value === 'published' ? 'plan' : 'review',
            $this->chambersOf(new Collection([$membership]))->where('is_active', true)->doesntExist() => 'chamber',
            default => null,
        };
    }

    /** @return Builder<OrganizationDoctor> */
    private function memberships(): Builder
    {
        return OrganizationDoctor::query()->where('status', MembershipStatus::Active->value)->where('appointments_enabled', true);
    }

    /**
     * @param  Collection<int, OrganizationDoctor>  $memberships
     * @return Builder<Chamber>
     */
    private function chambersOf(Collection $memberships): Builder
    {
        return Chamber::query()->where(function (Builder $query) use ($memberships): void {
            $query->whereRaw('1 = 0');

            foreach ($memberships as $membership) {
                $query->orWhere(fn (Builder $inner) => $inner
                    ->where('doctor_id', $membership->doctor_id)
                    ->where(fn (Builder $chamber) => $chamber
                        ->where('organization_id', $membership->organization_id)
                        ->orWhere(fn (Builder $shared) => $shared->whereNull('organization_id')->whereIn('id', $membership->appointment_chambers ?? []))));
            }
        });
    }

    private function covers(OrganizationDoctor $membership, Chamber $chamber): bool
    {
        return $chamber->organization_id === null
            ? in_array($chamber->id, $membership->appointment_chambers ?? [], true)
            : $chamber->organization_id === $membership->organization_id;
    }

    /** @param  Collection<int, Chamber>  $chambers */
    private function scope(OrgScope $scope, int $doctorId, Collection $chambers): DoctorScope
    {
        $permissions = [
            ...($scope->can(OrgPermission::AppointmentsView) ? [AssistantPermission::AppointmentsView->value] : []),
            ...($scope->can(OrgPermission::AppointmentsManage) ? [AssistantPermission::AppointmentsBook->value] : []),
            ...($scope->can(OrgPermission::AppointmentsStatus) ? [AssistantPermission::AppointmentsStatus->value] : []),
        ];

        return new DoctorScope($doctorId, $chambers->where('doctor_id', $doctorId)->modelKeys(), $permissions, $scope->userId);
    }
}
