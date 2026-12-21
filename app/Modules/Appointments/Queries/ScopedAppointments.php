<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Queries;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Database\Eloquent\Builder;

final class ScopedAppointments
{
    /** @param  list<int>  $chamberIds */
    public static function inChambers(array $chamberIds): Builder
    {
        return Appointment::query()->whereIn('chamber_id', $chamberIds);
    }

    public static function for(DoctorScope $scope): Builder
    {
        return Appointment::query()
            ->where('doctor_id', $scope->doctorId)
            ->when($scope->chamberIds !== null, fn (Builder $query) => $query->whereIn('chamber_id', $scope->chamberIds));
    }
}
