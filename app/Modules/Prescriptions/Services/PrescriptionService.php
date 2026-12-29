<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\DraftInputData;
use App\Modules\Prescriptions\Data\PatientData;
use App\Modules\Prescriptions\Data\PrescriptionData;
use App\Modules\Prescriptions\Data\PrescriptionSummaryData;
use App\Modules\Prescriptions\Data\RxFilterData;
use App\Modules\Prescriptions\Data\StartInputData;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxTemplate;
use App\Modules\Prescriptions\Support\RxDefaults;
use App\Modules\Prescriptions\Support\RxRules;
use App\Modules\Prescriptions\Support\VitalsRow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class PrescriptionService
{
    private const array SUMMARY_COLUMNS = ['id', 'doctor_id', 'patient_id', 'number', 'status', 'revision', 'chamber_id', 'date', 'created_at', 'finalized_at', 'follow_up_date', 'follow_up_of_id', 'submitted_at'];

    public function __construct(private PatientService $patients, private PrescriptionComposer $composer, private DosageSuggestionService $dosages) {}

    public function list(DoctorScope $scope, RxFilterData $filters): LengthAwarePaginator
    {
        $term = $filters->search;
        $withChamber = Chamber::query()->where('doctor_id', $scope->doctorId)->count() > 1;

        $page = $this->visible($scope)
            ->with(['patient:id,name,phone,age,gender', 'patient.links', 'chamber:id,name', 'followUpOf:id,number', 'diagnoses.diagnosis'])
            ->when($filters->chamber_id, fn (Builder $query, int $chamberId) => $query->where('chamber_id', $chamberId))
            ->when($filters->status, fn (Builder $query, RxStatus $status) => $query->where('status', $status->value))
            ->when($filters->submitted === true, fn (Builder $query) => $query->where('status', RxStatus::Draft->value)->whereNotNull('submitted_at'))
            ->when($filters->submitted === false, fn (Builder $query) => $query->whereNull('submitted_at'))
            ->when($filters->from, fn (Builder $query, string $from) => $query->where('date', '>=', $from))
            ->when($filters->to, fn (Builder $query, string $to) => $query->where('date', '<=', $to))
            ->when($term, fn (Builder $query, string $term) => $query->forceIndex('prescriptions_doctor_id_deleted_at_id_index')->where(fn (Builder $inner) => $inner
                ->where('number', 'like', "{$term}%")
                ->orWhere('ref', $term)
                ->orWhereIntegerInRaw('patient_id', $this->patientIdsMatching($scope, $term))))
            ->orderByDesc('id')
            ->paginate($filters->per_page, self::SUMMARY_COLUMNS, page: $filters->page);

        return $this->summarise($page, $scope, $withChamber);
    }

    /**
     * @return list<int>
     */
    private function patientIdsMatching(DoctorScope $scope, string $term): array
    {
        return DoctorPatient::query()
            ->join('patients', 'patients.id', '=', 'doctor_patient.patient_id')
            ->where('doctor_patient.doctor_id', $scope->doctorId)
            ->where(fn (Builder $query) => $query
                ->where('patients.name', 'like', "%{$term}%")
                ->orWhere('patients.phone', 'like', "{$term}%")
                ->orWhere('doctor_patient.code', 'like', "{$term}%"))
            ->pluck('doctor_patient.patient_id')
            ->all();
    }

    public function forPatients(DoctorScope $scope, array $patientIds): array
    {
        $rows = $this->visible($scope)
            ->whereIn('patient_id', $patientIds)
            ->with(['patient:id,name,phone,age,gender', 'patient.links', 'chamber:id,name', 'followUpOf:id,number', 'diagnoses.diagnosis'])
            ->orderByDesc('id')
            ->limit(100)
            ->get(self::SUMMARY_COLUMNS);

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
            $content['history']['allergies'] = $this->withKnownAllergies($content['history']['allergies'], $original->patientRecord());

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
                'created_by_user_id' => $scope->userId,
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

        return $this->visible($scope)
            ->whereIn('follow_up_of_id', $ids)
            ->where('status', '!=', RxStatus::Voided->value)
            ->orderBy('id')
            ->pluck('id', 'follow_up_of_id')
            ->all();
    }

    public function overview(DoctorScope $scope): array
    {
        $now = CarbonImmutable::now();

        $row = $this->visible($scope)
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
        return $this->visible($scope)
            ->where('status', RxStatus::Finalized->value)
            ->whereNotNull('appointment_id')
            ->pluck('appointment_id')
            ->all();
    }

    /**
     * @param  list<int>  $patientIds
     * @return list<int>
     */
    public function appointmentIdsOf(DoctorScope $scope, array $patientIds): array
    {
        return $this->visible($scope)
            ->whereIn('patient_id', $patientIds)
            ->whereNotNull('appointment_id')
            ->pluck('appointment_id')
            ->all();
    }

    /**
     * @return list<array{id: int|null, prescription_id: int|null, recorded_at: string, vitals: array<string, string>}>
     */
    public function vitalsOf(DoctorScope $scope, int $patientId, int $limit): array
    {
        return $this->visible($scope)
            ->where('patient_id', $patientId)
            ->where('status', RxStatus::Finalized->value)
            ->whereHas('vitals')
            ->with('vitals')
            ->latest('date')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Prescription $prescription): array => [
                'id' => null,
                'prescription_id' => $prescription->id,
                'recorded_at' => $prescription->date->format('Y-m-d').' '.($prescription->finalized_at ?? $prescription->created_at)->format('H:i:s'),
                'vitals' => VitalsRow::typed($prescription->vitals),
            ])
            ->all();
    }

    public function start(DoctorScope $scope, StartInputData $data): PrescriptionData
    {
        abort_if($data->chamber_id !== null && ! $scope->allows($data->chamber_id), 403);

        return DB::transaction(function () use ($scope, $data): PrescriptionData {
            $appointment = $data->appointment_id
                ? ScopedAppointments::for($scope)->findOrFail($data->appointment_id)
                : null;

            $patient = $appointment
                ? $this->patients->fromAppointment($scope, $appointment)
                : $this->patients->find($scope, $data->patient_id);

            $existing = $this->visible($scope)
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
                'chamber_id' => $this->draftChamber($scope, $data->chamber_id ?? $appointment?->chamber_id),
                'status' => RxStatus::Draft,
                'revision' => 1,
                'lock_version' => 1,
                'date' => CarbonImmutable::now()->toDateString(),
                'content' => $this->seedContent($scope, $patient),
                'created_by_user_id' => $scope->userId,
            ]);

            return PrescriptionData::fromModel($prescription->setRelation('patient', $patient));
        });
    }

    private function seedContent(DoctorScope $scope, Patient $patient): array
    {
        $content = RxDefaults::content();
        $carried = $this->carried($scope, $patient);
        $content['history'] = $carried['history'];
        $content['history']['allergies'] = $this->withKnownAllergies($carried['history']['allergies'], $patient);
        $content['gynaeHistory'] = $carried['gynaeHistory'] ?? $content['gynaeHistory'];
        $content['bodyMetrics']['activity_level'] = $carried['bodyMetrics']['activity_level'] ?? '';
        $content['bodyMetrics']['ideal_weight_unit'] = $carried['bodyMetrics']['ideal_weight_unit'] ?? 'kg';
        $content['vitals']['weight'] = (string) $patient->weight;
        $content['vitals']['height'] = (string) $patient->height;

        return $content;
    }

    private function carried(DoctorScope $scope, Patient $patient): array
    {
        $previous = $this->visible($scope)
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

    private function withKnownAllergies(array $written, Patient $patient): array
    {
        $name = fn (string $text): string => mb_strtolower(trim($text));
        $names = array_map($name, array_column($written, 'text'));
        $missing = collect($patient->allergies ?? [])
            ->unique($name)
            ->reject(fn (string $text): bool => in_array($name($text), $names, true))
            ->map(fn (string $text): array => ['text' => $text, 'note' => '']);

        return collect($written)->concat($missing)->take(RxRules::MAX_HISTORY_ITEMS)->all();
    }

    public function find(DoctorScope $scope, int $id): PrescriptionData
    {
        return PrescriptionData::fromModel($this->accessible($scope, $id));
    }

    public function idForCode(DoctorScope $scope, string $code): ?int
    {
        $uuid = preg_match('~/rx/([0-9a-f-]{36})~i', $code, $match) === 1 ? $match[1] : null;

        return $this->visible($scope)
            ->when($uuid, fn (Builder $query, string $uuid) => $query->where('uuid', $uuid), fn (Builder $query) => $query
                ->where(fn (Builder $inner) => $inner->where('ref', $code)->orWhere('number', $code))
                ->orderByRaw('ref = ? DESC', [$code]))
            ->value('id');
    }

    public function saveDraft(DoctorScope $scope, int $id, DraftInputData $data): PrescriptionData
    {
        abort_if($data->chamber_id !== null && ! $scope->allows($data->chamber_id), 403);

        if ($scope->isAssistant() && $data->chamber_id === null) {
            throw ValidationException::withMessages(['chamber_id' => __('prescriptions::messages.chamber_required')]);
        }

        return DB::transaction(function () use ($scope, $id, $data): PrescriptionData {
            $prescription = $this->accessible($scope, $id, lock: true);

            $this->assertAssistantMayEdit($scope, $prescription);

            abort_if($prescription->status === RxStatus::Voided, 409, __('prescriptions::messages.locked'));
            abort_if($prescription->isLocked(), 409, __('prescriptions::messages.locked_after_day'));
            abort_if($prescription->lock_version !== $data->lock_version, 409, __('prescriptions::messages.stale'));

            $prescription->update([
                'content' => RxDefaults::normalize($data->content),
                'chamber_id' => $data->chamber_id,
                'date' => $data->date,
                'lock_version' => $prescription->lock_version + 1,
                ...($scope->isAssistant() ? ['submitted_at' => null, 'submitted_by_user_id' => null] : []),
            ]);

            if ($prescription->status === RxStatus::Finalized) {
                $this->forgetDosageHistory($scope);
            }

            return PrescriptionData::fromModel($prescription);
        });
    }

    public function submit(DoctorScope $scope, int $id): PrescriptionData
    {
        return DB::transaction(function () use ($scope, $id): PrescriptionData {
            $prescription = $this->accessible($scope, $id, lock: true);

            $this->assertAssistantMayEdit($scope, $prescription);

            if ($prescription->status !== RxStatus::Draft) {
                throw ValidationException::withMessages(['status' => __('prescriptions::messages.only_draft_submit')]);
            }

            $prescription->update(['submitted_at' => now(), 'submitted_by_user_id' => $scope->userId]);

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

            if (RxDefaults::isBlank($prescription->content)) {
                throw ValidationException::withMessages(['content' => __('prescriptions::messages.empty')]);
            }

            $prescription->update([
                'status' => RxStatus::Finalized,
                'number' => $prescription->number ?? $this->newNumber($prescription),
                'finalized_at' => now(),
                'lock_version' => $prescription->lock_version + 1,
            ]);

            if ($firstSave) {
                $this->settle($scope, $prescription);
            }

            $this->forgetDosageHistory($scope);

            return PrescriptionData::fromModel($prescription);
        });
    }

    /** The rest of a save that happened on a device: what online saving does around the prescription itself. */
    public function afterSync(DoctorScope $scope, Prescription $prescription, bool $firstSave): void
    {
        if ($prescription->number === null) {
            $prescription->update(['number' => $this->newNumber($prescription)]);
        }

        if ($firstSave) {
            $this->settle($scope, $prescription);
        }

        $this->forgetDosageHistory($scope);
    }

    private function newNumber(Prescription $prescription): string
    {
        return sprintf('RX-%06d%s', $prescription->id, $prescription->revision > 1 ? "-R{$prescription->revision}" : '');
    }

    /** On the first save, the prescription it corrects is cancelled and the visit is done. */
    private function settle(DoctorScope $scope, Prescription $prescription): void
    {
        if ($prescription->amends_id) {
            Prescription::query()
                ->where('doctor_id', $scope->doctorId)
                ->whereKey($prescription->amends_id)
                ->get()
                ->each->update(['status' => RxStatus::Voided->value, 'void_reason' => 'Amended by '.$prescription->number]);
        }

        if ($prescription->appointment_id) {
            ScopedAppointments::for($scope)
                ->whereKey($prescription->appointment_id)
                ->where('status', AppointmentStatus::Confirmed->value)
                ->get()
                ->each->update(['status' => AppointmentStatus::Completed->value]);
        }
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
                'created_by_user_id' => $scope->userId,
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

    public function delete(DoctorScope $scope, int $id): void
    {
        DB::transaction(function () use ($scope, $id): void {
            $this->owned($scope, $id, lock: true)->delete();
            $this->forgetDosageHistory($scope);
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

    public function visible(DoctorScope $scope): Builder
    {
        $draft = RxStatus::Draft->value;

        return Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->when($scope->chamberIds !== null, fn (Builder $query) => $query
                ->where(fn (Builder $inner) => $inner->whereNull('chamber_id')->orWhereIn('chamber_id', $scope->chamberIds)))
            ->when(! $scope->can(AssistantPermission::PrescriptionsDraft), fn (Builder $query) => $query->where('status', '!=', $draft))
            ->when(! $scope->can(AssistantPermission::PrescriptionsView), fn (Builder $query) => $query
                ->where('status', $draft)
                ->whereNull('amends_id')
                ->whereNull('follow_up_of_id'));
    }

    private function accessible(DoctorScope $scope, int $id, bool $lock = false): Prescription
    {
        $prescription = $this->owned($scope, $id, $lock);

        abort_if($scope->isAssistant() && ! $this->visible($scope)->whereKey($prescription->id)->exists(), 403);

        return $prescription;
    }

    private function draftChamber(DoctorScope $scope, ?int $chamberId): ?int
    {
        if (! $scope->isAssistant() || $chamberId !== null) {
            return $chamberId;
        }

        if (count($scope->chamberIds ?? []) === 1) {
            return $scope->chamberIds[0];
        }

        throw ValidationException::withMessages(['chamber_id' => __('prescriptions::messages.chamber_required')]);
    }

    private function assertAssistantMayEdit(DoctorScope $scope, Prescription $prescription): void
    {
        abort_if($scope->isAssistant() && $prescription->status !== RxStatus::Draft, 403);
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
