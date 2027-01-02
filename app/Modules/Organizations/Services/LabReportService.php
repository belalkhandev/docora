<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Enums\LabReportKind;
use App\Modules\Organizations\Enums\LabReportStatus;
use App\Modules\Organizations\Enums\LabReportStep;
use App\Modules\Organizations\Enums\LabResultFlag;
use App\Modules\Organizations\Enums\LabResultKind;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\LabReport;
use App\Modules\Organizations\Models\LabSignatory;
use App\Modules\Organizations\Models\LabTestParameter;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class LabReportService
{
    public const string AUTO = 'auto';

    public function __construct(private OrgActivityLogger $activity) {}

    /** @return array<string, mixed> */
    public function screen(OrgScope $scope, int $id): array
    {
        $order = LabOrder::query()->where('organization_id', $scope->organizationId())->live()
            ->with(['bill', 'labTest.parameters', 'report.enteredBy:id,name', 'report.releasedBy:id,name'])->findOrFail($id);
        abort_unless($order->isTyped(), 404);

        $report = $order->report;
        $rows = $report?->isReleased() ? $this->savedRows($report) : $this->entryRows($order);

        return [
            'order' => [
                ...LabOrderService::row($order),
                'patient_age' => $order->bill->patient_age,
                'patient_gender' => $order->bill->patient_gender,
                'referred_by' => $order->bill->referred_by,
                'delivery_at' => $order->bill->delivery_at?->toIso8601String(),
            ],
            'report' => [
                'kind' => ($report?->kind ?? $order->labTest->report_kind)->value,
                'status' => $report?->status->value,
                'version' => $report?->version ?? 0,
                'sample' => $report === null ? $order->labTest?->sample : $report->sample,
                'findings' => $report === null ? $order->labTest?->findings_template : $report->findings,
                'impression' => $report?->impression,
                'note' => $report?->note,
                'returned_reason' => $report?->returned_reason,
                'entered_by' => $report?->enteredBy?->name,
                'entered_at' => $report?->entered_at?->toIso8601String(),
                'released_by' => $report?->releasedBy?->name,
                'released_at' => $report?->released_at?->toIso8601String(),
                'signatories' => array_column($report?->signatories ?? [], 'name'),
                'corrections' => array_map(fn (array $correction): array => Arr::only($correction, ['reason', 'by', 'at']), $report?->corrections ?? []),
            ],
            'rows' => $rows,
            'removed' => $report === null || $report->isReleased() ? [] : $this->removedResults($order),
            'signatories' => LabSignatory::query()->where('organization_id', $scope->organizationId())->where('is_active', true)->orderBy('id')->get()
                ->map(fn (LabSignatory $signatory): array => $signatory->only(['id', 'name', 'designation']))->all(),
            'canRelease' => $scope->can(OrgPermission::LabVerify),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public function save(OrgScope $scope, int $id, array $data, LabReportStep $step): void
    {
        abort_if($step === LabReportStep::Release && ! $scope->can(OrgPermission::LabVerify), 403);

        $this->change($scope, $id, function (LabOrder $order) use ($scope, $data, $step): void {
            $report = $order->report;
            $kind = $report?->kind ?? $order->labTest?->report_kind ?? LabReportKind::File;

            if ($order->report_path !== null) {
                $this->refuse('This test already has an uploaded report. Replace that file instead.');
            }

            if ($kind === LabReportKind::File) {
                $this->refuse('This test takes an uploaded file, not typed results.');
            }

            if ($report?->isReleased()) {
                $this->refuse('This report is released. Correct it first.');
            }

            $this->checkVersion($report, (int) $data['version']);

            $results = $kind === LabReportKind::Values ? $this->results($order, $data['results'] ?? []) : null;
            $findings = $kind === LabReportKind::Text ? $this->text($data['findings'] ?? null) : null;

            if ($step !== LabReportStep::Draft && ($kind === LabReportKind::Values ? $results === [] : $findings === null)) {
                $this->refuse($kind === LabReportKind::Values ? 'Enter at least one result.' : 'Write the findings.');
            }

            $report = LabReport::query()->updateOrCreate(['lab_order_id' => $order->id], [
                'organization_id' => $order->organization_id,
                'kind' => $kind,
                'status' => $step === LabReportStep::Draft ? LabReportStatus::Draft : LabReportStatus::Submitted,
                'version' => ($report?->version ?? 0) + 1,
                'department' => $order->labTest?->department ?? $report?->department,
                'sample' => $this->text($data['sample'] ?? null),
                'results' => $results,
                'findings' => $findings,
                'impression' => $kind === LabReportKind::Text ? $this->text($data['impression'] ?? null) : null,
                'note' => $this->text($data['note'] ?? null),
                'returned_reason' => $step === LabReportStep::Draft ? $report?->returned_reason : null,
                'entered_by' => $step === LabReportStep::Release ? $report?->entered_by ?? $scope->userId : $scope->userId,
                'entered_at' => $step === LabReportStep::Release ? $report?->entered_at ?? now() : now(),
            ]);

            if ($order->status === LabOrderStatus::Ordered) {
                $order->update(['status' => LabOrderStatus::Collected, 'collected_at' => now()]);
            }

            if ($step === LabReportStep::Submit) {
                $this->log($scope, 'lab.report_submitted', $order);
            }

            if ($step === LabReportStep::Release) {
                $this->publish($scope, $order, $report, $data['signatory_ids'] ?? []);
            }
        });
    }

    public function sendBack(OrgScope $scope, int $id, int $version, string $reason): void
    {
        $this->change($scope, $id, function (LabOrder $order) use ($scope, $version, $reason): void {
            $report = $order->report;

            if ($report?->status !== LabReportStatus::Submitted) {
                $this->refuse('This report is not waiting to be checked.');
            }

            $this->checkVersion($report, $version);
            $report->update(['status' => LabReportStatus::Draft, 'returned_reason' => $reason, 'version' => $report->version + 1]);
            $this->log($scope, 'lab.report_returned', $order);
        });
    }

    public function correct(OrgScope $scope, int $id, string $reason): void
    {
        $this->change($scope, $id, function (LabOrder $order) use ($scope, $reason): void {
            $report = $order->report;

            if (! $report?->isReleased()) {
                $this->refuse('Only a released report can be corrected.');
            }

            $report->update([
                'status' => LabReportStatus::Draft,
                'version' => $report->version + 1,
                'corrections' => [...($report->corrections ?? []), [
                    'reason' => $reason,
                    'by' => $scope->organization->users()->find($scope->userId)?->name,
                    'at' => now()->toIso8601String(),
                    'released_at' => $report->released_at?->toIso8601String(),
                    'released_by' => $report->releasedBy?->name,
                    ...$report->only(['sample', 'results', 'findings', 'impression', 'note', 'signatories']),
                ]],
                'signatories' => null,
                'released_by' => null,
                'released_at' => null,
            ]);
            $order->update(['status' => LabOrderStatus::Collected, 'ready_at' => null, 'delivered_at' => null, 'report_by' => null, 'doctor_seen_at' => null]);
            $this->log($scope, 'lab.report_corrected', $order);
        });
    }

    public function discard(OrgScope $scope, int $id): void
    {
        $this->change($scope, $id, function (LabOrder $order) use ($scope): void {
            $report = $order->report;

            if ($report === null) {
                return;
            }

            if ($report->isReleased() || filled($report->corrections)) {
                $this->refuse('A report that was released once cannot be thrown away.');
            }

            $report->delete();
            $this->log($scope, 'lab.report_discarded', $order);
        });
    }

    /** @param  list<int|string>  $signatoryIds */
    private function publish(OrgScope $scope, LabOrder $order, LabReport $report, array $signatoryIds): void
    {
        $ids = array_values(array_unique(array_map(intval(...), $signatoryIds)));
        $signatories = LabSignatory::query()->where('organization_id', $order->organization_id)->where('is_active', true)->whereIn('id', $ids)->orderBy('id')->get();

        if ($signatories->count() !== count($ids)) {
            throw ValidationException::withMessages(['signatory_ids' => 'Pick people from your signature list.']);
        }

        $report->update([
            'status' => LabReportStatus::Released,
            'signatories' => $signatories->map(fn (LabSignatory $signatory): array => $signatory->only(['name', 'designation', 'qualification', 'signature_path']))->all(),
            'released_by' => $scope->userId,
            'released_at' => now(),
        ]);
        $order->update(['status' => LabOrderStatus::Ready, 'ready_at' => now(), 'delivered_at' => null, 'report_by' => $scope->userId, 'doctor_seen_at' => null]);
        $this->log($scope, 'lab.report_released', $order);
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return list<array<string, mixed>>
     */
    private function results(LabOrder $order, array $entries): array
    {
        $given = collect($entries)->keyBy('parameter_id');
        $positions = collect($entries)->pluck('parameter_id')->flip();
        $gender = $order->bill->patient_gender;
        $results = [];
        $errors = [];

        foreach ($order->labTest?->parameters ?? [] as $parameter) {
            $entry = $given->get($parameter->id) ?? [];
            $value = $this->text($entry['value'] ?? null);

            if ($value === null) {
                continue;
            }

            if ($parameter->kind === LabResultKind::Number && preg_match(LabTestParameter::NUMBER, $value) !== 1) {
                $errors["results.{$positions[$parameter->id]}.value"] = "{$parameter->name} needs a number.";

                continue;
            }

            $reference = array_key_exists('reference', $entry) ? $this->text($entry['reference']) : $parameter->referenceFor($gender);
            $chosen = $entry['flag'] ?? self::AUTO;
            $results[] = [
                'parameter_id' => $parameter->id,
                'section' => $parameter->section,
                'name' => $parameter->name,
                'unit' => $parameter->unit,
                'value' => $value,
                'reference' => $reference,
                'flag' => $chosen === self::AUTO ? $parameter->flagFor($value, $gender, $reference)?->value : LabResultFlag::from($chosen)->value,
                'flag_chosen' => $chosen !== self::AUTO,
                'note' => $this->text($entry['note'] ?? null),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $results;
    }

    /** @return list<array<string, mixed>> */
    private function entryRows(LabOrder $order): array
    {
        $gender = $order->bill->patient_gender;
        $saved = collect($order->report?->results ?? [])->keyBy('parameter_id');

        return collect($order->labTest?->parameters ?? [])->map(function (LabTestParameter $parameter) use ($gender, $saved): array {
            $result = $saved->get($parameter->id);
            [$low, $high] = $parameter->limits($gender);

            return [
                'parameter_id' => $parameter->id,
                'section' => $parameter->section,
                'name' => $parameter->name,
                'kind' => $parameter->kind->value,
                'unit' => $parameter->unit,
                'choices' => $parameter->choices ?? [],
                'low' => $low,
                'high' => $high,
                'normal_text' => $parameter->normal_text,
                'usual_reference' => $parameter->referenceFor($gender),
                'value' => $result['value'] ?? '',
                'reference' => $result === null ? $parameter->referenceFor($gender) : $result['reference'],
                'flag' => $result !== null && $result['flag_chosen'] ? $result['flag'] : self::AUTO,
                'note' => $result['note'] ?? '',
            ];
        })->values()->all();
    }

    /** @return list<array<string, mixed>> */
    private function savedRows(LabReport $report): array
    {
        return array_map(fn (array $result): array => [...$result, 'kind' => LabResultKind::Text->value, 'choices' => [], 'low' => null, 'high' => null, 'normal_text' => null, 'usual_reference' => $result['reference'], 'note' => $result['note'] ?? ''], $report->results ?? []);
    }

    /** @return list<string> */
    private function removedResults(LabOrder $order): array
    {
        $current = collect($order->labTest?->parameters ?? [])->pluck('id')->all();

        return collect($order->report?->results ?? [])->reject(fn (array $result): bool => in_array($result['parameter_id'], $current, true))
            ->map(fn (array $result): string => trim("{$result['name']}: {$result['value']} {$result['unit']}"))->values()->all();
    }

    private function change(OrgScope $scope, int $id, callable $work): void
    {
        DB::transaction(function () use ($scope, $id, $work): void {
            $order = LabOrder::query()->where('organization_id', $scope->organizationId())->live()->lockForUpdate()->findOrFail($id);
            $work($order->load(['bill', 'labTest.parameters', 'report']));
        });
    }

    private function checkVersion(?LabReport $report, int $version): void
    {
        if (($report?->version ?? 0) !== $version) {
            throw ValidationException::withMessages(['version' => 'Somebody else changed this report. Reload the page to see it.']);
        }
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['report' => $message]);
    }

    private function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function log(OrgScope $scope, string $action, LabOrder $order): void
    {
        $this->activity->log($order->organization_id, $scope->userId, $action, $order, ['name' => $order->name, 'status' => $order->status->value]);
    }
}
