<?php

namespace App\Modules\Chambers\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Catalog\Actions\RefreshCatalogCountsAction;
use App\Modules\Catalog\Models\Area;
use App\Modules\Chambers\Data\ChamberData;
use App\Modules\Chambers\Data\ChamberInputData;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Hospitals\Models\Hospital;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ChamberService
{
    public function __construct(
        private SyncDoctorIndexAction $index,
        private RefreshCatalogCountsAction $counts,
    ) {}

    public function list(int $doctorId): array
    {
        return $this->owned($doctorId)
            ->orderBy('position')
            ->get()
            ->map(ChamberData::fromModel(...))
            ->all();
    }

    public function find(int $doctorId, int $id): ChamberData
    {
        return ChamberData::fromModel($this->owned($doctorId)->findOrFail($id));
    }

    public function listFor(DoctorScope $scope): array
    {
        return array_values(array_filter(
            $this->list($scope->doctorId),
            fn (ChamberData $chamber): bool => $scope->allows($chamber->id),
        ));
    }

    public function create(int $doctorId, ChamberInputData $data, ?int $organizationId = null): ChamberData
    {
        return DB::transaction(function () use ($doctorId, $data, $organizationId): ChamberData {
            $position = (int) Chamber::query()->where('doctor_id', $doctorId)->max('position') + 1;
            $chamber = Chamber::query()->create(['is_active' => true, ...$this->attributes($doctorId, $data), 'doctor_id' => $doctorId, 'organization_id' => $organizationId, 'position' => $position]);

            $this->refresh($doctorId);

            return ChamberData::fromModel($chamber->load(['area.city', 'hospital:id,slug,name,name_bn']));
        });
    }

    public function update(int $doctorId, int $id, ChamberInputData $data): ChamberData
    {
        return DB::transaction(function () use ($doctorId, $id, $data): ChamberData {
            $chamber = Chamber::query()->where('doctor_id', $doctorId)->findOrFail($id);
            $chamber->update($this->attributes($doctorId, $data));

            $this->refresh($doctorId);

            return ChamberData::fromModel($chamber->load(['area.city', 'hospital:id,slug,name,name_bn']));
        });
    }

    public function setActive(int $doctorId, int $id, bool $active): ChamberData
    {
        return DB::transaction(function () use ($doctorId, $id, $active): ChamberData {
            $chamber = Chamber::query()->where('doctor_id', $doctorId)->findOrFail($id);
            $chamber->update(['is_active' => $active]);

            $this->refresh($doctorId);

            return ChamberData::fromModel($chamber->load(['area.city', 'hospital:id,slug,name,name_bn']));
        });
    }

    public function delete(int $doctorId, int $id): void
    {
        $chamber = Chamber::query()->where('doctor_id', $doctorId)->findOrFail($id);

        if (Appointment::query()->where('chamber_id', $chamber->id)->exists()) {
            throw ValidationException::withMessages(['chamber' => __('chambers::messages.has_appointments')]);
        }

        if (Chamber::query()->where('doctor_id', $doctorId)->count() === 1) {
            throw ValidationException::withMessages(['chamber' => __('chambers::messages.last_chamber')]);
        }

        $chamber->delete();
        $this->refresh($doctorId);
    }

    private function owned(int $doctorId): Builder
    {
        return Chamber::query()
            ->where('doctor_id', $doctorId)
            ->with(['area.city', 'hospital:id,slug,name,name_bn']);
    }

    private function attributes(int $doctorId, ChamberInputData $data): array
    {
        $unclaimed = Doctor::query()->unclaimed()->whereKey($doctorId)->exists();
        $schedule = $data->normalizedSchedule();

        if ($data->fee === null && ! $unclaimed) {
            throw ValidationException::withMessages(['fee' => __('validation.required', ['attribute' => 'fee'])]);
        }

        $area = Area::query()
            ->where('slug', $data->area)
            ->when($data->city, fn ($query, string $city) => $query->whereHas('city', fn ($cities) => $cities->where('slug', $city)))
            ->firstOrFail();

        return [
            'area_id' => $area->id,
            'hospital_id' => $data->hospital ? Hospital::query()->where('slug', $data->hospital)->value('id') : null,
            'name' => $data->name,
            'address' => $data->address,
            'phone' => $data->phone,
            'fee' => $data->fee,
            'slot_minutes' => $data->slot_minutes,
            'daily_limit' => $data->daily_limit,
            'advance_days' => $data->advance_days,
            'auto_confirm' => $data->auto_confirm,
            ...($data->is_active === null ? [] : ['is_active' => $data->is_active]),
            'schedule' => $schedule,
            ...($unclaimed && ! in_array(true, array_column($schedule, 'is_open'), true) ? [] : ['hours_note' => null]),
            'latitude' => $area->latitude,
            'longitude' => $area->longitude,
        ];
    }

    private function refresh(int $doctorId): void
    {
        $this->index->handle(Doctor::query()->findOrFail($doctorId));
        $this->counts->handle();
    }
}
