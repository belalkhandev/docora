<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\VitalsInputData;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\PatientVital;
use App\Modules\Prescriptions\Support\Units;
use App\Modules\Prescriptions\Support\VitalsRow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PatientVitalService
{
    private const int LIMIT = 100;

    public function __construct(
        private readonly PatientService $patients,
        private readonly PrescriptionService $prescriptions,
    ) {}

    /**
     * Vital signs added on the patient page together with those written on saved prescriptions, newest first.
     *
     * @return list<array{id: int|null, prescription_id: int|null, recorded_at: string, vitals: array<string, string>}>
     */
    public function history(DoctorScope $scope, int $patientId): array
    {
        $added = PatientVital::query()
            ->where('doctor_id', $scope->doctorId)
            ->where('patient_id', $patientId)
            ->latest()
            ->latest('id')
            ->limit(self::LIMIT)
            ->get()
            ->map($this->row(...))
            ->all();

        return collect([...$added, ...$this->prescriptions->vitalsOf($scope, $patientId, self::LIMIT)])
            ->sortByDesc('recorded_at')
            ->take(self::LIMIT)
            ->values()
            ->all();
    }

    /**
     * Save new vital signs. A weight or height also becomes the patient's current one, which new prescriptions start with.
     *
     * @return array{id: int|null, prescription_id: int|null, recorded_at: string, vitals: array<string, string>}
     */
    public function record(DoctorScope $scope, int $patientId, VitalsInputData $data, ?string $uuid = null, ?CarbonImmutable $recordedAt = null): array
    {
        $patient = $this->patients->find($scope, $patientId);
        $columns = VitalsRow::columns(array_filter($data->toArray(), fn (mixed $value): bool => $value !== null));

        if ($columns === null) {
            throw ValidationException::withMessages(['vitals' => __('prescriptions::messages.vitals_empty')]);
        }

        return DB::transaction(function () use ($scope, $patient, $columns, $uuid, $recordedAt): array {
            $vital = PatientVital::query()->create([
                'doctor_id' => $scope->doctorId,
                'patient_id' => $patient->id,
                'recorded_by_user_id' => $scope->userId,
                ...$columns,
                ...array_filter(['uuid' => $uuid, 'created_at' => $recordedAt]),
            ]);

            $hasNewer = $recordedAt !== null && PatientVital::query()
                ->where('doctor_id', $scope->doctorId)->where('patient_id', $patient->id)->where('created_at', '>', $recordedAt)->exists();

            $current = array_filter([
                'weight' => $columns['weight'] === null ? null : (string) round((float) Units::kg($columns['weight'], $columns['weight_unit']), 2),
                'height' => $columns['height'] === null ? null : (string) round((float) Units::cm($columns['height'], $columns['height_unit']), 1),
            ]);

            if ($current !== [] && ! $hasNewer) {
                DoctorPatient::query()
                    ->where('doctor_id', $scope->doctorId)
                    ->where('patient_id', $patient->id)
                    ->firstOrFail()
                    ->update($current);
            }

            return $this->row($vital->refresh());
        });
    }

    public function delete(DoctorScope $scope, int $patientId, int $id): void
    {
        PatientVital::query()
            ->where('doctor_id', $scope->doctorId)
            ->where('patient_id', $patientId)
            ->findOrFail($id)
            ->delete();
    }

    /**
     * @return array{id: int|null, prescription_id: int|null, recorded_at: string, vitals: array<string, string>}
     */
    private function row(PatientVital $vital): array
    {
        return [
            'id' => $vital->id,
            'prescription_id' => null,
            'recorded_at' => $vital->created_at->format('Y-m-d H:i:s'),
            'vitals' => VitalsRow::typed($vital),
        ];
    }
}
