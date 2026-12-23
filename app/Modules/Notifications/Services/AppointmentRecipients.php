<?php

namespace App\Modules\Notifications\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Services\ManagedChambers;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final readonly class AppointmentRecipients
{
    public function __construct(private ManagedChambers $chambers) {}

    /**
     * Everyone who follows a chamber's appointments, except the person who added this one.
     *
     * @return Collection<int, User>
     */
    public function for(Appointment $appointment, ?int $addedBy): Collection
    {
        $ids = [
            Doctor::query()->whereKey($appointment->doctor_id)->value('user_id'),
            ...$this->assistants($appointment),
            ...$this->organizationStaff($appointment),
        ];

        return User::query()->whereIn('id', array_diff(array_filter($ids), [$addedBy]))->where('is_active', true)->get();
    }

    /** @return list<int> */
    private function assistants(Appointment $appointment): array
    {
        return Assistant::query()
            ->where('doctor_id', $appointment->doctor_id)
            ->whereHas('chambers', fn (Builder $query) => $query->whereKey($appointment->chamber_id))
            ->get()
            ->filter(fn (Assistant $assistant): bool => in_array(AssistantPermission::AppointmentsView->value, $assistant->grantedPermissions(), true))
            ->pluck('user_id')->values()->all();
    }

    /** @return list<int> */
    private function organizationStaff(Appointment $appointment): array
    {
        $organization = $this->chambers->organizationFor($appointment->chamber_id);

        if ($organization === null) {
            return [];
        }

        return OrganizationMember::query()
            ->where('organization_id', $organization->id)
            ->get()
            ->filter(fn (OrganizationMember $member): bool => in_array(OrgPermission::AppointmentsView, $member->effectivePermissions(), true))
            ->pluck('user_id')->values()->all();
    }
}
