<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Sms\Http\Controllers\SmsPanelController;
use App\Modules\Sms\Support\SmsOwner;
use Illuminate\Database\Eloquent\Builder;

/**
 * Texts the patients who have an appointment in a chamber the organization runs.
 */
final class SmsController extends SmsPanelController
{
    protected function owner(): SmsOwner
    {
        return SmsOwner::organization(app(OrgScope::class)->organizationId());
    }

    protected function pages(): string
    {
        return 'Org/Sms';
    }

    protected function senderName(): string
    {
        return app(OrgScope::class)->organization->name;
    }

    protected function people(): array
    {
        $latest = $this->appointments()->selectRaw('MAX(id) AS id')->groupBy('patient_phone')->orderByDesc('id')->limit(self::MAX_RECIPIENTS)->pluck('id');

        return Appointment::query()->whereIn('id', $latest)->orderByDesc('id')->get(['id', 'patient_name', 'patient_phone', 'reference'])
            ->map(fn (Appointment $appointment): array => ['id' => $appointment->id, 'name' => $appointment->patient_name, 'phone' => $appointment->patient_phone, 'code' => $appointment->reference])
            ->all();
    }

    protected function peopleByIds(array $ids): array
    {
        return $this->appointments()->whereIn('id', $ids)->orderBy('id')->get(['id', 'patient_name', 'patient_phone'])
            ->map(fn (Appointment $appointment): array => ['name' => $appointment->patient_name, 'phone' => $appointment->patient_phone])
            ->all();
    }

    protected function namesByPhone(array $phones): array
    {
        return $this->appointments()->whereIn('patient_phone', $phones)->orderBy('id')->pluck('patient_name', 'patient_phone')->all();
    }

    /** @return Builder<Appointment> */
    private function appointments(): Builder
    {
        $scope = app(OrgScope::class);

        return ScopedAppointments::inChambers($scope->can(OrgPermission::AppointmentsView) ? app(ManagedChambers::class)->ids($scope) : []);
    }
}
