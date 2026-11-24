<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\AgeLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class PortalRecords
{
    /**
     * Every patient on this phone: the account holder first, then the family members under them.
     *
     * @return Collection<int, Patient>
     */
    public function family(string $phone): Collection
    {
        return Patient::query()
            ->where('phone', $phone)
            ->orderByRaw('parent_id IS NOT NULL')
            ->orderBy('id')
            ->get();
    }

    public function people(Collection $family): array
    {
        return $family->map(fn (Patient $patient): array => [
            'id' => $patient->id,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'age' => $patient->date_of_birth ? AgeLabel::from($patient->date_of_birth) : $patient->age,
            'is_child' => $patient->parent_id !== null,
        ])->all();
    }

    public function appointments(string $phone): array
    {
        return Appointment::query()
            ->whereIn('patient_phone', PhoneNumber::variants($phone))
            ->with(['doctor:id,title,first_name,last_name', 'chamber:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'reference' => $appointment->reference,
                'patient' => $appointment->patient_name,
                'doctor' => $appointment->doctor?->fullName(),
                'chamber' => $appointment->chamber?->name,
                'date' => $appointment->date->toDateString(),
                'serial' => $appointment->serial,
                'time' => $appointment->expected_time,
                'status' => $appointment->status->value,
                'reason' => $appointment->reason,
            ])
            ->all();
    }

    public function prescriptions(Collection $family): array
    {
        return $this->completed($family)
            ->with(['doctor:id,title,first_name,last_name', 'chamber:id,name', 'patient:id,name', 'diagnoses.diagnosis'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (Prescription $prescription): array => [
                'id' => $prescription->id,
                'number' => $prescription->number,
                'patient' => $prescription->patient->name,
                'doctor' => $prescription->doctor?->fullName(),
                'chamber' => $prescription->chamber?->name,
                'date' => $prescription->date->toDateString(),
                'diagnoses' => $prescription->diagnoses->map(fn ($row): string => $row->diagnosis->label())->all(),
                'follow_up_date' => $prescription->follow_up_date?->toDateString(),
            ])
            ->all();
    }

    public function prescription(Collection $family, int $id): array
    {
        $prescription = $this->completed($family)
            ->with(['doctor:id,title,first_name,last_name', 'chamber:id,name', 'patient'])
            ->findOrFail($id);

        $content = $prescription->content;

        return [
            'id' => $prescription->id,
            'number' => $prescription->number,
            'date' => $prescription->date->toDateString(),
            'doctor' => $prescription->doctor?->fullName(),
            'chamber' => $prescription->chamber?->name,
            'patient' => [
                'name' => $prescription->patient->name,
                'gender' => $prescription->patient->gender,
                'age' => $prescription->patient->date_of_birth ? AgeLabel::from($prescription->patient->date_of_birth) : $prescription->patient->age,
            ],
            'complaints' => $this->lines($content['complaints'] ?? []),
            'diagnoses' => $this->lines($content['diagnoses'] ?? []),
            'investigations' => $this->lines($content['investigations'] ?? []),
            'medicines' => array_map(fn (array $medicine): array => [
                'name' => (string) ($medicine['name'] ?? ''),
                'generic' => (string) ($medicine['generic'] ?? ''),
                'note' => (string) ($medicine['note'] ?? ''),
                'steps' => array_map(fn (array $step): array => [
                    'frequency' => (string) ($step['frequency'] ?? ''),
                    'instruction' => (string) ($step['instruction'] ?? ''),
                    'duration' => (string) ($step['duration'] ?? ''),
                ], array_values($medicine['steps'] ?? [])),
            ], array_values($content['medicines'] ?? [])),
            'advices' => $this->lines($content['advices'] ?? []),
            'follow_up_date' => $prescription->follow_up_date?->toDateString(),
            'follow_up_note' => (string) ($content['followUp']['note'] ?? ''),
        ];
    }

    private function completed(Collection $family): Builder
    {
        return Prescription::query()
            ->whereIn('patient_id', $family->pluck('id'))
            ->where('status', RxStatus::Finalized->value);
    }

    private function lines(array $items): array
    {
        return array_values(array_filter(array_map(function ($item): string {
            if (is_array($item)) {
                $text = trim((string) ($item['text'] ?? $item['name'] ?? $item['label'] ?? ''));
                $note = trim((string) ($item['duration'] ?? $item['note'] ?? ''));

                return $note === '' ? $text : "{$text} ({$note})";
            }

            return trim((string) $item);
        }, $items), fn (string $line): bool => $line !== ''));
    }
}
