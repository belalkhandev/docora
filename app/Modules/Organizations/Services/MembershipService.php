<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Jobs\OrgDrugFanout;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final readonly class MembershipService
{
    public function __construct(private OrganizationDirectory $directory, private OrgActivityLogger $activity, private DoctorBillingService $billing, private OrgPublicPages $pages, private ManagedChambers $chambers) {}

    /** @return Collection<int, OrganizationDoctor> */
    public function activeFor(Doctor $doctor): Collection
    {
        return OrganizationDoctor::query()
            ->with('organization:id,name,type,status,slug,settings,address,phone,logo_path')
            ->where('doctor_id', $doctor->id)
            ->where('status', MembershipStatus::Active->value)
            ->oldest('joined_at')
            ->get();
    }

    /** @return Collection<int, OrganizationDoctor> */
    public function forOrganization(OrgScope $scope): Collection
    {
        return OrganizationDoctor::query()
            ->with('doctor.specialties:id,name')
            ->where('organization_id', $scope->organizationId())
            ->where('status', MembershipStatus::Active->value)
            ->latest('joined_at')
            ->get();
    }

    /**
     * Leaving takes effect at once and the organization cannot block it.
     */
    public function leave(Doctor $doctor, int $organizationId): OrganizationDoctor
    {
        $membership = DB::transaction(function () use ($doctor, $organizationId): OrganizationDoctor {
            $membership = $this->active(fn ($query) => $query->where('doctor_id', $doctor->id)->where('organization_id', $organizationId));
            $this->end($membership, MembershipStatus::Left);
            $this->activity->log($organizationId, $doctor->user_id, 'doctor.left', $membership);

            return $membership;
        });

        $this->directory->forget($doctor->id);
        $this->billing->recheck($doctor->id);
        $this->pages->forget($organizationId);

        return $membership;
    }

    public function remove(OrgScope $scope, int $membershipId): OrganizationDoctor
    {
        $membership = DB::transaction(function () use ($scope, $membershipId): OrganizationDoctor {
            $membership = $this->active(fn ($query) => $query->whereKey($membershipId)->where('organization_id', $scope->organizationId()));
            $this->end($membership, MembershipStatus::Removed);
            $this->activity->log($scope->organizationId(), $scope->userId, 'doctor.removed', $membership, ['doctor_id' => $membership->doctor_id]);

            return $membership;
        });

        $this->directory->forget($membership->doctor_id);
        $this->billing->recheck($membership->doctor_id);
        $this->pages->forget($membership->organization_id);

        return $membership;
    }

    /** @param  list<int>|null  $chamberIds  null leaves appointment management as it is */
    public function preferences(Doctor $doctor, int $organizationId, bool $showOnOrgPage, bool $catalogEnabled, ?bool $appointmentsEnabled = null, ?array $chamberIds = null): OrganizationDoctor
    {
        $membership = $this->active(fn ($query) => $query->where('doctor_id', $doctor->id)->where('organization_id', $organizationId));
        $catalogChanged = $membership->catalog_enabled !== $catalogEnabled;
        $membership->update(['show_on_org_page' => $showOnOrgPage, 'catalog_enabled' => $catalogEnabled]);

        if ($appointmentsEnabled !== null) {
            DB::transaction(fn () => $this->chambers->share($membership, $appointmentsEnabled, $chamberIds ?? $membership->appointment_chambers ?? []));
        }

        if ($catalogChanged) {
            OrgDrugFanout::dispatch($organizationId, $catalogEnabled ? 'upsert' : 'delete', null, [$doctor->id]);
        }
        $this->activity->log($organizationId, $doctor->user_id, 'doctor.preferences', $membership, ['show_on_org_page' => $showOnOrgPage, 'catalog_enabled' => $catalogEnabled, 'appointments_enabled' => $membership->appointments_enabled]);
        $this->directory->forget($doctor->id);
        $this->pages->forget($organizationId);

        return $membership;
    }

    /**
     * Pick which of the doctor's chambers print on this organization's letterhead. A chamber uses at most one letterhead,
     * so choosing it here takes it away from any other organization.
     *
     * @param  list<int>  $chamberIds
     */
    public function letterheadChambers(Doctor $doctor, int $organizationId, array $chamberIds): OrganizationDoctor
    {
        $owned = Chamber::query()->where('doctor_id', $doctor->id)->whereIn('id', $chamberIds)->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

        return DB::transaction(function () use ($doctor, $organizationId, $owned): OrganizationDoctor {
            $membership = $this->active(fn ($query) => $query->where('doctor_id', $doctor->id)->where('organization_id', $organizationId));

            OrganizationDoctor::query()->where('doctor_id', $doctor->id)->whereKeyNot($membership->id)->whereNotNull('letterhead_chambers')->lockForUpdate()->get()
                ->each(fn (OrganizationDoctor $other) => $other->update(['letterhead_chambers' => array_values(array_diff($other->letterhead_chambers ?? [], $owned)) ?: null]));

            $membership->update(['letterhead_chambers' => $owned ?: null]);
            $this->activity->log($organizationId, $doctor->user_id, 'doctor.letterhead', $membership, ['chambers' => count($owned)]);

            return $membership;
        });
    }

    /** @param callable(Builder<OrganizationDoctor>): mixed $where */
    private function active(callable $where): OrganizationDoctor
    {
        $query = OrganizationDoctor::query()->where('status', MembershipStatus::Active->value)->lockForUpdate();
        $where($query);

        return $query->firstOrFail();
    }

    private function end(OrganizationDoctor $membership, MembershipStatus $status): void
    {
        $membership->update(['status' => $status, 'ended_at' => now(), 'subscription_id' => null]);

        if ($membership->catalog_enabled) {
            OrgDrugFanout::dispatch($membership->organization_id, 'delete', null, [$membership->doctor_id])->afterCommit();
        }
    }
}
