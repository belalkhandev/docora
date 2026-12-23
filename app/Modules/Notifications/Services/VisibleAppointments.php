<?php

namespace App\Modules\Notifications\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Organizations\Support\OrgScopeResolver;
use Illuminate\Database\Eloquent\Builder;

/** The appointments a person may see right now, by the same rules as the appointments pages. */
final readonly class VisibleAppointments
{
    public function __construct(
        private DoctorScopeResolver $doctors,
        private OrgScopeResolver $organizations,
        private DoctorAccess $access,
        private ManagedChambers $chambers,
    ) {}

    public function allowed(User $user): bool
    {
        return $this->organizationScope($user) !== null || $this->doctorScope($user) !== null;
    }

    /** @return Builder<Appointment>|null null when the person cannot see appointments at all */
    public function for(User $user): ?Builder
    {
        if ($scope = $this->organizationScope($user)) {
            return ScopedAppointments::inChambers($this->chambers->ids($scope));
        }

        $scope = $this->doctorScope($user);

        return $scope === null ? null : ScopedAppointments::for($scope);
    }

    /** The page a notification opens: the appointment, or the list for organization staff who cannot edit. */
    public function url(User $user, int $appointmentId): string
    {
        if (! $user->hasRole(UserRole::Organization)) {
            return route('dashboard.appointments.edit', $appointmentId, absolute: false);
        }

        return $this->organizationScope($user)?->can(OrgPermission::AppointmentsManage)
            ? route('org.appointments.edit', $appointmentId, absolute: false)
            : $this->listUrl($user);
    }

    public function listUrl(User $user): string
    {
        return route($user->hasRole(UserRole::Organization) ? 'org.appointments.index' : 'dashboard.appointments.index', absolute: false);
    }

    private function organizationScope(User $user): ?OrgScope
    {
        $scope = $this->organizations->resolve($user);

        return $scope !== null
            && $scope->organization->isActive()
            && $scope->organization->type->can(OrgCapability::Appointments)
            && $scope->can(OrgPermission::AppointmentsView) ? $scope : null;
    }

    private function doctorScope(User $user): ?DoctorScope
    {
        $scope = $this->doctors->find($user);

        if ($scope === null || ! $scope->can(AssistantPermission::AppointmentsView)) {
            return null;
        }

        $doctor = Doctor::query()->find($scope->doctorId);

        return $doctor !== null && $this->access->has($doctor, Feature::Appointments) ? $scope : null;
    }
}
