<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\DraftInputData;
use App\Modules\Prescriptions\Data\PatientData;
use App\Modules\Prescriptions\Data\PrescriptionData;
use App\Modules\Prescriptions\Data\PrescriptionSummaryData;
use App\Modules\Prescriptions\Data\RxFilterData;
use App\Modules\Prescriptions\Data\StartInputData;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxTemplate;
use App\Modules\Prescriptions\Support\RxDefaults;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class PrescriptionService
{
    public function __construct(private PatientService $patients, private PrescriptionComposer $composer, private PatientNotifier $notifier, private DosageSuggestionService $dosages) {}

    public function list(DoctorScope $scope, RxFilterData $filters): LengthAwarePaginator
    {
        $term = $filters->search;
        $withChamber = Chamber::query()->where('doctor_id', $scope->doctorId)->count() > 1;

        $page = Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->with(['patient:id,name,phone,age,gender', 'patient.links', 'chamber:id,name', 'followUpOf:id,number', 'diagnoses.diagnosis'])
            ->when($filters->status, fn (Builder $query, RxStatus $status) => $query->where('status', $status->value))
            ->when($filters->from, fn (Builder $query, string $from) => $query->where('date', '>=', $from))
            ->when($filters->to, fn (Builder $query, string $to) => $query->where('date', '<=', $to))
            ->when($term, fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('number', 'like', "{$term}%")
                ->orWhereHas('patient', fn (Builder $patient) => $patient
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "{$term}%"))
                ->orWhereHas('patient.links', fn (Builder $link) => $link
                    ->where('doctor_id', $scope->doctorId)
                    ->where('code', 'like', "{$term}%"))))
            ->orderByDesc('id')
            ->paginate($filters->per_page, ['id', 'doctor_id', 'patient_id', 'number', 'status', 'revision', 'chamber_id', 'date', 'created_at', 'finalized_at', 'follow_up_date', 'follow_up_of_id'], page: $filters->page);

        return $this->summarise($page, $scope, $withChamber);
    }

    public function forPatients(DoctorScope $scope, array $patientIds): array
    {
        $rows = Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->whereIn('patient_id', $patientIds)
            ->with(['patient:id,name,phone,age,gender', 'patient.links', 'chamber:id,name', 'followUpOf:id,number', 'diagnoses.diagnosis'])
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'doctor_id', 'patient_id', 'number', 'status', 'revision', 'chamber_id', 'date', 'created_at', 'finalized_at', 'follow_up_date', 'follow_up_of_id']);

        $children = $this->followUpChildren($scope, $rows->pluck('id')->all());

        return $rows->map(fn (Prescription $prescription) => PrescriptionSummaryData::fromModel($prescription, true, $children[$prescription->id] ?? null))->all();
    }

    public function followUp(DoctorScope $scope, int $id): PrescriptionData
    {
        return DB::transaction(function () use ($scope, $id): PrescriptionData {
            $original = $this->owned($scope, $id, lock: true);

            if ($original->status !== RxStatus::Finalized) {
                throw ValidationException::withMessages(['status' => __('prescriptions::messages.only_saved_follow_up')]);
            }

            $existing = Prescription::query()->where('doctor_id', $scope->doctorId)->where('follow_up_of_id', $original->id)
                ->where('status', RxStatus::Draft->value)->with('patient')->first();

            $content = $original->content;
            $content['followUp'] = RxDefaults::content()['followUp'];

            $copy = $existing ?? Prescription::query()->create([
                'doctor_id' => $scope->doctorId,
                'patient_id' => $original->patient_id,
                'chamber_id' => $original->chamber_id,
                'follow_up_of_id' => $original->id,
                'status' => RxStatus::Draft,
                'revision' => 1,
                'lock_version' => 1,
                'date' => CarbonImmutable::now()->toDateString(),
                'content' => $content,
            ])->setRelation('patient', $original->patient);

            return PrescriptionData::fromModel($copy);
        });
    }

    private function summarise(LengthAwarePaginator $page, DoctorScope $scope, bool $withChamber): LengthAwarePaginator
    {
        $children = $this->followUpChildren($scope, collect($page->items())->pluck('id')->all());

        return $page->through(fn (Prescription $prescription) => PrescriptionSummaryData::fromModel($prescription, $withChamber, $children[$prescription->id] ?? null));
    }

    private function followUpChildren(DoctorScope $scope, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->whereIn('follow_up_of_id', $ids)
            ->where('status', '!=', RxStatus::Voided->value)
            ->orderBy('id')
            ->pluck('id', 'follow_up_of_id')
            ->all();
    }

    public function overview(DoctorScope $scope): array
    {
        $now = CarbonImmutable::now();

        $row = Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->selectRaw("COALESCE(SUM(status = 'draft'), 0) AS drafts")
            ->selectRaw("COALESCE(SUM(status = 'finalized' AND finalized_at >= ?), 0) AS today", [$now->startOfDay()])
            ->selectRaw("COALESCE(SUM(status = 'finalized' AND finalized_at >= ?), 0) AS month", [$now->startOfMonth()])
            ->selectRaw("COALESCE(SUM(status = 'voided'), 0) AS voided")
            ->toBase()
            ->first();

        return [
            'drafts' => (int) $row->drafts,
            'finalized_today' => (int) $row->today,
            'finalized_this_month' => (int) $row->month,
            'voided' => (int) $row->voided,
        ];
    }

    public function writtenAppointmentIds(DoctorScope $scope): array
    {
        return Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->where('status', RxStatus::Finalized->value)
            ->whereNotNull('appointment_id')
            ->pluck('appointment_id')
            ->all();
    }

    public function start(DoctorScope $scope, StartInputData $data): PrescriptionData
    {
        return DB::transaction(function () use ($scope, $data): PrescriptionData {
            $appointment = $data->appointment_id
                ? ScopedAppointments::for($scope)->findOrFail($data->appointment_id)
                : null;

            $patient = $appointment
                ? $this->patients->fromAppointment($scope, $appointment)
                : $this->patients->find($scope, $data->patient_id);

            $existing = Prescription::query()
                ->where('doctor_id', $scope->doctorId)
                ->where('status', RxStatus::Draft->value)
                ->when($appointment, fn (Builder $query) => $query->where('appointment_id', $appointment->id),
                    fn (Builder $query) => $query->where('patient_id', $patient->id))
                ->with('patient')
                ->first();

            if ($existing) {
                return PrescriptionData::fromModel($existing);
            }

            $prescription = Prescription::query()->create([
                'doctor_id' => $scope->doctorId,
                'patient_id' => $patient->id,
                'appointment_id' => $appointment?->id,
                'chamber_id' => $data->chamber_id ?? $appointment?->chamber_id,
                'status' => RxStatus::Draft,
                'revision' => 1,
                'lock_version' => 1,
                'date' => CarbonImmutable::now()->toDateString(),
                'content' => $this->seedContent($scope, $patient),
            ]);

            return PrescriptionData::fromModel($prescription->setRelation('patient', $patient));
        });
    }

    private function seedContent(DoctorScope $scope, Patient $patient): array
    {
        $content = RxDefaults::content();
        $carried = $this->carried($scope, $patient);
        $content['history'] = $carried['history'];
        $content['gynaeHistory'] = $carried['gynaeHistory'] ?? $content['gynaeHistory'];
        $content['bodyMetrics']['activity_level'] = $carried['bodyMetrics']['activity_level'] ?? '';
        $content['bodyMetrics']['ideal_weight_unit'] = $carried['bodyMetrics']['ideal_weight_unit'] ?? 'kg';
        $content['vitals']['weight'] = (string) $patient->weight;
        $content['vitals']['height'] = (string) $patient->height;

        return $content;
    }

    private function carried(DoctorScope $scope, Patient $patient): array
    {
        $previous = Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->where('patient_id', $patient->id)
            ->where('status', RxStatus::Finalized->value)
            ->latest('id')
            ->first(['id', 'doctor_id', 'patient_id']);

        if ($previous !== null) {
            return $this->composer->carried($previous);
        }

        $entries = fn (?array $items): array => array_map(fn (string $text): array => ['text' => $text, 'note' => ''], $items ?? []);

        return ['history' => [
            ...RxDefaults::content()['history'],
            'allergies' => $entries($patient->allergies),
            'conditions' => $entries($patient->conditions),
        ]];
    }

    public function find(DoctorScope $scope, int $id): PrescriptionData
    {
        return PrescriptionData::fromModel($this->owned($scope, $id));
    }

    public function saveDraft(DoctorScope $scope, int $id, DraftInputData $data): PrescriptionData
    {
        return DB::transaction(function () use ($scope, $id, $data): PrescriptionData {
            $prescription = $this->owned($scope, $id, lock: true);

            abort_if($prescription->status === RxStatus::Voided, 409, __('prescriptions::messages.locked'));
            abort_if($prescription->isLocked(), 409, __('prescriptions::messages.locked_after_day'));
            abort_if($prescription->lock_version !== $data->lock_version, 409, __('prescriptions::messages.stale'));

            $prescription->update([
                'content' => RxDefaults::normalize($data->content),
                'chamber_id' => $data->chamber_id,
                'date' => $data->date,
                'lock_version' => $prescription->lock_version + 1,
            ]);

            if ($prescription->status === RxStatus::Finalized) {
                $this->forgetDosageHistory($scope);
            }

            return PrescriptionData::fromModel($prescription);
        });
    }

    public function finalize(DoctorScope $scope, int $id): PrescriptionData
    {
        return DB::transaction(function () use ($scope, $id): PrescriptionData {
            $prescription = $this->owned($scope, $id, lock: true);

            abort_if($prescription->status === RxStatus::Voided, 409, __('prescriptions::messages.locked'));
            abort_if($prescription->isLocked(), 409, __('prescriptions::messages.locked_after_day'));

            $firstSave = $prescription->status === RxStatus::Draft;
            $medicines = $prescription->content['medicines'] ?? [];
            $diagnoses = $prescription->content['diagnoses'] ?? [];

            if ($medicines === [] && $diagnoses === []) {
                throw ValidationException::withMessages(['content' => __('prescriptions::messages.empty')]);
            }

            $suffix = $prescription->revision > 1 ? "-R{$prescription->revision}" : '';

            $prescription->update([
                'status' => RxStatus::Finalized,
                'number' => $prescription->number ?? sprintf('RX-%06d%s', $prescription->id, $suffix),
                'finalized_at' => now(),
                'lock_version' => $prescription->lock_version + 1,
            ]);

            if ($firstSave && $prescription->amends_id) {
                Prescription::query()
                    ->where('doctor_id', $scope->doctorId)
                    ->whereKey($prescription->amends_id)
                    ->get()
                    ->each->update(['status' => RxStatus::Voided->value, 'void_reason' => 'Amended by '.$prescription->number]);
            }

            if ($firstSave) {
                $this->notifier->ready($prescription);
            }

            if ($firstSave && $prescription->appointment_id) {
                ScopedAppointments::for($scope)
                    ->whereKey($prescription->appointment_id)
                    ->where('status', AppointmentStatus::Confirmed->value)
                    ->get()
                    ->each->update(['status' => AppointmentStatus::Completed->value]);
            }

            $this->forgetDosageHistory($scope);

            return PrescriptionData::fromModel($prescription);
        });
    }

    public function amend(DoctorScope $scope, int $id, string $reason): PrescriptionData
    {
        return DB::transaction(function () use ($scope, $id, $reason): PrescriptionData {
            $original = $this->owned($scope, $id, lock: true);

            if ($original->status !== RxStatus::Finalized) {
                throw ValidationException::withMessages(['status' => __('prescriptions::messages.only_saved_amend')]);
            }

            abort_if($original->isLocked(), 409, __('prescriptions::messages.locked_after_day'));

            $existing = Prescription::query()->where('doctor_id', $scope->doctorId)->where('amends_id', $original->id)
                ->where('status', RxStatus::Draft->value)->with('patient')->first();

            $copy = $existing ?? Prescription::query()->create([
                'doctor_id' => $scope->doctorId,
                'patient_id' => $original->patient_id,
                'appointment_id' => $original->appointment_id,
                'chamber_id' => $original->chamber_id,
                'amends_id' => $original->id,
                'status' => RxStatus::Draft,
                'lock_version' => 1,
                'revision' => $original->revision + 1,
                'date' => $original->date->toDateString(),
                'content' => $original->content,
                'void_reason' => $reason,
            ])->setRelation('patient', $original->patient);

            return PrescriptionData::fromModel($copy);
        });
    }

    public function void(DoctorScope $scope, int $id, string $reason): PrescriptionData
    {
        return DB::transaction(function () use ($scope, $id, $reason): PrescriptionData {
            $prescription = $this->owned($scope, $id, lock: true);

            if ($prescription->status !== RxStatus::Finalized) {
                throw ValidationException::withMessages(['status' => __('prescriptions::messages.only_saved_void')]);
            }

            abort_if($prescription->isLocked(), 409, __('prescriptions::messages.locked_after_day'));

            $prescription->update([
                'status' => RxStatus::Voided,
                'void_reason' => $reason,
                'lock_version' => $prescription->lock_version + 1,
            ]);

            $this->forgetDosageHistory($scope);

            return PrescriptionData::fromModel($prescription);
        });
    }

    public function templates(DoctorScope $scope): array
    {
        return RxTemplate::query()
            ->where('doctor_id', $scope->doctorId)
            ->orderBy('name')
            ->get(['id', 'name', 'group_name', 'content'])
            ->map(fn (RxTemplate $template): array => $this->templatePayload($template))
            ->all();
    }

    public function createTemplate(DoctorScope $scope, string $name, ?string $group, array $content): array
    {
        unset($content['history'], $content['vitals'], $content['bodyMetrics']);
        $content['custom'] = RxDefaults::custom($content['custom'] ?? null);

        $template = RxTemplate::query()->create([
            'doctor_id' => $scope->doctorId,
            'name' => trim($name),
            'group_name' => filled($group) ? trim($group) : null,
            'content' => $content,
        ]);

        return $this->templatePayload($template);
    }

    public function updateTemplate(DoctorScope $scope, int $id, string $name, ?string $group): array
    {
        $template = RxTemplate::query()->where('doctor_id', $scope->doctorId)->findOrFail($id);
        $template->update(['name' => trim($name), 'group_name' => filled($group) ? trim($group) : null]);

        return $this->templatePayload($template);
    }

    public function deleteTemplate(DoctorScope $scope, int $id): void
    {
        RxTemplate::query()->where('doctor_id', $scope->doctorId)->findOrFail($id)->delete();
    }

    private function templatePayload(RxTemplate $template): array
    {
        return ['id' => $template->id, 'name' => $template->name, 'group' => $template->group_name, 'content' => RxDefaults::expose($template->content)];
    }

    private function forgetDosageHistory(DoctorScope $scope): void
    {
        DB::afterCommit(fn () => $this->dosages->forget($scope->doctorId));
    }

    public function patientFor(Prescription $prescription): PatientData
    {
        return PatientData::fromModel($prescription->patientRecord());
    }

    private function owned(DoctorScope $scope, int $id, bool $lock = false): Prescription
    {
        return Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->with('patient')
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->findOrFail($id);
    }
}
