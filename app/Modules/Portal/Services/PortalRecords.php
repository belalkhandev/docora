<?php

namespace App\Modules\Portal\Services;

use App\Modules\Appointments\Actions\ChangeAppointmentStatusAction;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\QueueService;
use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorSignature;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Services\LabOrderService;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Data\PatientData;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Services\RxSettingsService;
use App\Modules\Prescriptions\Support\AgeLabel;
use App\Modules\Prescriptions\Support\MedicineLines;
use App\Modules\Prescriptions\Support\RxDefaults;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class PortalRecords
{
    public function __construct(private RxSettingsService $settings, private ChamberService $chambers, private QueueService $queue, private LabOrderService $labOrders, private ChangeAppointmentStatusAction $status, private ClosedAccounts $closed) {}

    /**
     * Every patient on this phone: the account holder first, then the family members under them.
     *
     * @return Collection<int, Patient>
     */
    public function family(string $phone): Collection
    {
        $closedAt = $this->closed->closedAt($phone);

        // After a deletion, only people who are new since then or got a new prescription.
        return Patient::query()
            ->where('phone', $phone)
            ->when($closedAt !== null, fn (Builder $query) => $query->where(fn (Builder $new) => $new
                ->where('created_at', '>', $closedAt)
                ->orWhereHas('prescriptions', fn (Builder $prescription) => $prescription->where('finalized_at', '>', $closedAt))))
            ->orderByRaw('parent_id IS NOT NULL')
            ->orderBy('id')
            ->get();
    }

    /** Somebody who only booked a visit, or only gave a sample at a clinic, has no patient record yet. */
    public function exist(string $phone): bool
    {
        return $this->family($phone)->isNotEmpty()
            || $this->visits($phone)->exists()
            || $this->labBills($phone)->exists();
    }

    public function holderName(Collection $family, string $phone): string
    {
        return (string) ($family->first()?->name
            ?? $this->visits($phone)->latest('id')->value('patient_name')
            ?? $this->labBills($phone)->latest('id')->value('patient_name'));
    }

    /** @return Builder<Appointment> */
    private function visits(string $phone): Builder
    {
        return $this->closed->hideOld(Appointment::query()->whereIn('patient_phone', PhoneNumber::variants($phone)), $phone);
    }

    /** @return Builder<PatientBill> */
    private function labBills(string $phone): Builder
    {
        return $this->closed->hideOld(PatientBill::query()->whereIn('patient_phone', PhoneNumber::variants($phone)), $phone)
            ->whereIn('id', LabOrder::query()->select('patient_bill_id'));
    }

    public function people(Collection $family): array
    {
        return $family->map(fn (Patient $patient): array => [
            'id' => $patient->id,
            'name' => $patient->name,
            'is_child' => $patient->parent_id !== null,
            'gender' => $patient->gender,
            'age' => $patient->date_of_birth ? AgeLabel::from($patient->date_of_birth) : $patient->age,
        ])->all();
    }

    public function home(Collection $family, string $phone, ?int $personId): array
    {
        $person = $family->firstWhere('id', $personId) ?? $family->first();
        $last = $person === null ? null : $this->completed(collect([$person]))
            ->with(['doctor:id,title,first_name,last_name', 'chamber:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first();

        $appointments = $this->appointments($phone, $family->count() > 1 ? $person?->name : null);
        $today = CarbonImmutable::now()->toDateString();

        return [
            'person_id' => $person?->id,
            'person' => $person?->name,
            'last' => $last === null ? null : $this->latest($last),
            'alerts' => $last === null ? [] : $this->alerts($last, $person->name),
            'next_appointment' => collect($appointments['upcoming'])->first(),
            'recent_appointments' => array_slice($appointments['history'], 0, 2),
            'recent_prescriptions' => $person === null ? [] : array_slice($this->prescriptions(collect([$person])), 0, 2),
            'last_appointment' => collect($appointments['history'])->first(fn (array $item): bool => $item['date'] <= $today),
        ];
    }

    /**
     * @return array{upcoming: list<array>, history: list<array>}
     */
    public function appointments(string $phone, ?string $person = null): array
    {
        $today = CarbonImmutable::now()->toDateString();

        $visits = $this->visits($phone)
            ->when($person !== null, fn (Builder $query) => $query->whereRaw('LOWER(TRIM(patient_name)) = ?', [mb_strtolower(trim($person))]))
            ->with(['doctor:id,title,first_name,last_name', 'chamber:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(200)
            ->get();
        $billed = $this->billed($visits->pluck('id')->all());

        $rows = $visits->toBase()
            ->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'patient' => $appointment->patient_name,
                'doctor' => $appointment->doctor?->fullName(),
                'chamber' => $appointment->chamber?->name,
                'date' => $appointment->date->toDateString(),
                'serial' => $appointment->serialLabel(),
                'time' => $appointment->expected_time,
                'status' => $appointment->status->value,
                'can_cancel' => $this->canCancel($appointment, $billed),
            ]);

        $isUpcoming = fn (array $item): bool => $item['date'] >= $today
            && in_array($item['status'], [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value], true);

        return [
            'upcoming' => $rows->filter($isUpcoming)->sortBy('date')->values()->all(),
            'history' => $rows->reject($isUpcoming)->values()->all(),
        ];
    }

    /**
     * Where a visit of today or later stands in the queue.
     *
     * @return array<string, mixed>
     */
    public function serial(string $phone, int $id): array
    {
        $appointment = $this->visits($phone)->where('date', '>=', CarbonImmutable::now()->toDateString())->with('chamber.doctor')->findOrFail($id);

        return [
            ...$this->queue->patient($appointment),
            'patient' => $appointment->patient_name,
            'doctor' => $appointment->chamber->doctor->fullName(),
            'chamber' => $appointment->chamber->name,
            'address' => $appointment->chamber->address,
            'phone' => $appointment->chamber->phone,
            'date' => $appointment->date->toDateString(),
            'can_cancel' => $this->canCancel($appointment, $this->billed([$appointment->id])),
        ];
    }

    public function cancel(string $phone, int $id): void
    {
        DB::transaction(function () use ($phone, $id): void {
            $appointment = $this->visits($phone)->lockForUpdate()->findOrFail($id);

            if (! $this->canCancel($appointment, $this->billed([$appointment->id]))) {
                throw ValidationException::withMessages(['appointment' => __('appointments::messages.not_cancellable')]);
            }

            $this->status->transition($appointment, AppointmentStatus::Cancelled, tell: false);
        });
    }

    /**
     * Which of these visits a clinic has made a bill for.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function billed(array $ids): array
    {
        return PatientBill::query()->whereIn('appointment_id', $ids)->whereNull('cancelled_at')->pluck('appointment_id')->all();
    }

    /**
     * Once the patient is called in, or the clinic made a bill for the visit, only the chamber can cancel it.
     *
     * @param  list<int>  $billed
     */
    private function canCancel(Appointment $appointment, array $billed): bool
    {
        return in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)
            && $appointment->date->toDateString() >= CarbonImmutable::now()->toDateString()
            && $appointment->called_at === null
            && ! in_array($appointment->id, $billed, true);
    }

    public function reportFile(string $phone, int $id): StreamedResponse
    {
        return $this->labOrders->file($this->labReports($phone)->with('bill')->findOrFail($id));
    }

    /** @return Builder<LabOrder> */
    private function labReports(string $phone): Builder
    {
        return $this->closed->hideOld($this->labOrders->forPhone($phone), $phone, 'ready_at');
    }

    /** @return list<array<string, mixed>> */
    public function reports(string $phone): array
    {
        return $this->labReports($phone)->with(['bill', 'organization:id,name'])->latest('ready_at')->latest('id')->limit(200)->get()
            ->map(fn (LabOrder $order): array => [
                'id' => $order->id,
                'name' => $order->name,
                'patient' => $order->bill->patient_name,
                'place' => $order->organization->name,
                'date' => $order->ready_at->toDateString(),
            ])->all();
    }

    public function prescriptions(Collection $family): array
    {
        return $this->completed($family)
            ->with(['doctor:id,title,first_name,last_name', 'patient:id,name', 'diagnoses.diagnosis', 'medicines:id,prescription_id'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn (Prescription $prescription): array => [
                'id' => $prescription->id,
                'number' => $prescription->number,
                'patient' => $prescription->patient->name,
                'doctor' => $prescription->doctor?->fullName(),
                'date' => $prescription->date->toDateString(),
                'diagnoses' => $prescription->diagnoses->map(fn ($row): string => $row->diagnosis->label())->all(),
                'medicines' => $prescription->medicines->count(),
            ])
            ->all();
    }

    /**
     * Everything the sheet needs to draw the prescription exactly as the doctor's own layout prints it.
     */
    public function sheet(Collection $family, int $id): array
    {
        $prescription = $this->completed($family)->findOrFail($id);
        $doctor = Doctor::query()->with('specialties:id,name')->findOrFail($prescription->doctor_id);
        $settings = $this->settings->get(new DoctorScope($doctor->id));
        $patient = PatientData::fromModel($prescription->patientRecord())->toArray();

        foreach (['notes', 'allergies', 'conditions', 'guardian_name', 'guardian_phone', 'email', 'address', 'city'] as $private) {
            $patient[$private] = is_array($patient[$private] ?? null) ? [] : null;
        }

        return [
            'doctor' => [
                'name' => $doctor->fullName(),
                'degrees' => $doctor->degrees,
                'specialty' => $doctor->specialtyNames(),
                'registrationNumber' => (string) $doctor->registration_number,
                'signature' => app(DoctorSignature::class)->dataUri($doctor),
            ],
            'chamber' => $prescription->chamber_id === null ? null : [
                ...$this->chambers->find($doctor->id, $prescription->chamber_id)->toArray(),
                'letterhead' => app(OrganizationDirectory::class)->letterheadsFor($doctor->id)[$prescription->chamber_id] ?? null,
            ],
            'settings' => ['layout' => $settings['layout'], 'print' => $settings['print']],
            'patient' => $patient,
            'document' => [
                'number' => $prescription->number,
                'ref' => $prescription->getAttribute('ref'),
                'verify_url' => $prescription->verifyUrl(),
                'date' => $prescription->date->toDateString(),
                'content' => RxDefaults::expose($prescription->content),
            ],
        ];
    }

    private function latest(Prescription $prescription): array
    {
        $content = $prescription->content;

        return [
            'id' => $prescription->id,
            'number' => $prescription->number,
            'date' => $prescription->date->toDateString(),
            'doctor' => $prescription->doctor?->fullName(),
            'diagnoses' => $this->lines($content['diagnoses'] ?? []),
            'medicines' => MedicineLines::from($content['medicines'] ?? []),
            'tests' => $this->lines($content['investigations'] ?? []),
            'advices' => $this->lines($content['advices'] ?? []),
        ];
    }

    private function alerts(Prescription $last, string $person): array
    {
        $alerts = [];
        $doctor = $last->doctor?->fullName();

        if ($last->finalized_at !== null && $last->finalized_at->gte(now()->subDays(7))) {
            $alerts[] = [
                'kind' => 'prescription',
                'prescription_id' => $last->id,
                'doctor' => $doctor,
                'date' => $last->date->toDateString(),
                'title' => "New prescription from {$doctor}",
                'text' => $last->date->format('j M Y'),
                'href' => "/patient/prescriptions/{$last->id}",
                'action' => 'Open prescription',
            ];
        }

        if ($last->follow_up_date !== null && $last->follow_up_date->gte(CarbonImmutable::now()->startOfDay())) {
            $alerts[] = [
                'kind' => 'follow_up',
                'prescription_id' => $last->id,
                'doctor' => $doctor,
                'date' => $last->follow_up_date->toDateString(),
                'title' => 'Follow-up visit on '.$last->follow_up_date->format('j F'),
                'text' => trim("{$doctor}".($last->chamber ? ", {$last->chamber->name}" : '')),
                'href' => "/patient/prescriptions/{$last->id}",
                'action' => 'Open prescription',
            ];
        }

        return $alerts;
    }

    private function completed(Collection $family): Builder
    {
        $query = Prescription::query()
            ->whereIn('patient_id', $family->pluck('id'))
            ->where('status', RxStatus::Finalized->value);
        $phone = $family->first()?->phone;

        return $phone === null ? $query : $this->closed->hideOld($query, $phone, 'finalized_at');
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
