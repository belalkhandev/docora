<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Queries;

use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Data\AppointmentStatsData;
use App\Modules\Appointments\Enums\AppointmentView;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Doctors\Support\DoctorScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class AppointmentListQuery
{
    public function paginate(DoctorScope $scope, AppointmentFilterData $filters): LengthAwarePaginator
    {
        return $this->paginateFrom(ScopedAppointments::for($scope)->with('chamber:id,name'), $filters);
    }

    /** @param  Builder<Appointment>  $query */
    public function paginateFrom(Builder $query, AppointmentFilterData $filters): LengthAwarePaginator
    {
        $today = CarbonImmutable::now()->toDateString();

        $this->restrictDates($query, $filters, $today);

        if ($filters->search !== null) {
            $term = $filters->search;
            $query->where(fn (Builder $inner) => $inner
                ->where('patient_name', 'like', "%{$term}%")
                ->orWhere('patient_phone', 'like', "{$term}%")
                ->orWhere('reference', 'like', "{$term}%"));
        }

        $query
            ->when($filters->chamber_id, fn (Builder $inner, int $id) => $inner->where('chamber_id', $id))
            ->when($filters->doctor_id, fn (Builder $inner, int $id) => $inner->where('doctor_id', $id))
            ->when($filters->status, fn (Builder $inner, $status) => $inner->where('status', $status->value))
            ->when($filters->visit_type, fn (Builder $inner, VisitType $type) => $inner->where('visit_type', $type->value));

        if ($filters->view === AppointmentView::Past && ! $filters->hasDateRange()) {
            $query->orderByDesc('date')->orderByDesc('id');
        } else {
            $query->orderBy('date')->orderByRaw('serial IS NULL')->orderBy('serial_series')->orderBy('serial')->orderBy('id');
        }

        return $query->paginate($filters->per_page, page: $filters->page);
    }

    private function restrictDates(Builder $query, AppointmentFilterData $filters, string $today): void
    {
        if ($filters->hasDateRange()) {
            [$from, $to] = $filters->range();

            $query
                ->when($from, fn (Builder $inner, string $date) => $inner->where('date', '>=', $date))
                ->when($to, fn (Builder $inner, string $date) => $inner->where('date', '<=', $date));

            return;
        }

        match ($filters->view) {
            AppointmentView::Today => $query->where('date', $today),
            AppointmentView::Upcoming => $query->where('date', '>', $today),
            AppointmentView::Past => $query->where('date', '<', $today),
            AppointmentView::All => null,
        };
    }

    public function stats(DoctorScope $scope): AppointmentStatsData
    {
        return $this->statsFrom(ScopedAppointments::for($scope));
    }

    /** @param  Builder<Appointment>  $query */
    public function statsFrom(Builder $query): AppointmentStatsData
    {
        $today = CarbonImmutable::now()->toDateString();

        $row = $query
            ->selectRaw("COALESCE(SUM(date = ? AND status <> 'cancelled'), 0) AS today", [$today])
            ->selectRaw("COALESCE(SUM(status = 'pending'), 0) AS pending")
            ->selectRaw("COALESCE(SUM(date > ? AND status <> 'cancelled'), 0) AS upcoming", [$today])
            ->selectRaw("COALESCE(SUM(status = 'completed'), 0) AS completed")
            ->toBase()
            ->first();

        return new AppointmentStatsData((int) $row->today, (int) $row->pending, (int) $row->upcoming, (int) $row->completed);
    }
}
