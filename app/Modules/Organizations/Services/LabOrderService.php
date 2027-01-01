<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Enums\LabReportStatus;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Support\OrgScope;
use App\Support\RankedSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Billed lab tests on their way to a report. Report files are private: the organization's lab, the doctor who ordered
 * the test and the patient's own phone are the only ways to one.
 */
final readonly class LabOrderService
{
    public const array RELATIONS = ['bill', 'labTest', 'report'];

    public function __construct(private OrgActivityLogger $activity, private LabReportSheet $sheet) {}

    /** @return array<string, mixed> */
    public static function row(LabOrder $order): array
    {
        return [
            'id' => $order->id,
            'name' => $order->name,
            'status' => $order->status->value,
            'bill_id' => $order->patient_bill_id,
            'bill_number' => $order->bill->number(),
            'due' => $order->bill->due(),
            'patient_name' => $order->bill->patient_name,
            'patient_phone' => $order->bill->patient_phone,
            'doctor_name' => $order->bill->doctor_name,
            'created_at' => $order->created_at->toIso8601String(),
            'ready_at' => $order->ready_at?->toIso8601String(),
            'department' => $order->labTest?->department?->label(),
            'is_typed' => $order->isTyped(),
            'report_status' => $order->report?->status->value,
        ];
    }

    public function paginate(int $organizationId, ?string $search, ?string $status, int $perPage = 25, ?string $department = null): LengthAwarePaginator
    {
        return $this->search(LabOrder::query()->where('organization_id', $organizationId)->live(), $search)
            ->when($status === null, fn (Builder $query) => $query->where('status', '!=', LabOrderStatus::Delivered->value))
            ->when($status === LabReportStatus::Submitted->value, fn (Builder $query) => $query->whereHas('report', fn (Builder $report) => $report->where('status', $status)))
            ->when(LabOrderStatus::tryFrom((string) $status), fn (Builder $query, LabOrderStatus $only) => $query->where('status', $only->value))
            ->when($department, fn (Builder $query, string $name) => $query->whereHas('labTest', fn (Builder $test) => $test->where('department', $name)))
            ->with(self::RELATIONS)->latest('id')->paginate($perPage)->withQueryString();
    }

    public function forOrganization(int $organizationId, int $id): LabOrder
    {
        return LabOrder::query()->where('organization_id', $organizationId)->live()->with(self::RELATIONS)->findOrFail($id);
    }

    public function move(OrgScope $scope, int $id, LabOrderStatus $next): void
    {
        $this->change($scope, $id, function (LabOrder $order) use ($scope, $next): void {
            if ($order->status === $next) {
                return;
            }

            if (! $order->status->canBecome($next)) {
                throw ValidationException::withMessages(['status' => $next === LabOrderStatus::Ready ? 'Upload the report first.' : 'This test has already moved on. Reload the page.']);
            }

            if ($next === LabOrderStatus::Ordered && $order->report()->exists()) {
                throw ValidationException::withMessages(['status' => 'Results are already typed for this test. Throw them away first.']);
            }

            $order->update([
                'status' => $next,
                ...match ($next) {
                    LabOrderStatus::Ordered => ['collected_at' => null],
                    LabOrderStatus::Collected => ['collected_at' => now()],
                    LabOrderStatus::Ready => ['delivered_at' => null],
                    LabOrderStatus::Delivered => ['delivered_at' => now()],
                },
            ]);
            $this->log($scope, 'lab.status', $order);
        });
    }

    /** Save the report, or replace a wrong one. The old file goes only after the new one is in place. */
    public function report(OrgScope $scope, int $id, UploadedFile $file): void
    {
        $this->forOrganization($scope->organizationId(), $id);
        $path = $file->store("lab/{$scope->organizationId()}", 'local');

        if ($path === false) {
            throw new RuntimeException('The lab report could not be stored.');
        }

        try {
            $old = $this->change($scope, $id, function (LabOrder $order) use ($scope, $path): ?string {
                if ($order->report()->exists()) {
                    throw ValidationException::withMessages(['report' => 'This test has typed results. Throw them away before you upload a file.']);
                }

                $old = $order->report_path;
                $order->update([
                    'status' => LabOrderStatus::Ready,
                    'collected_at' => $order->collected_at ?? now(),
                    'ready_at' => now(),
                    'delivered_at' => null,
                    'report_path' => $path,
                    'report_by' => $scope->userId,
                    'doctor_seen_at' => null,
                ]);
                $this->log($scope, $old === null ? 'lab.report_added' : 'lab.report_replaced', $order);

                return $old;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($old !== null) {
            Storage::disk('local')->delete($old);
        }
    }

    public function file(LabOrder $order): Response
    {
        if ($order->status->hasReport() && $order->report?->isReleased()) {
            return $this->sheet->response($order->organization, collect([$order]));
        }

        $path = (string) $order->report_path;
        abort_unless($order->status->hasReport() && $path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, Str::slug("{$order->name} {$order->bill->number()}").'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function collectAll(OrgScope $scope, int $billId): void
    {
        DB::transaction(function () use ($scope, $billId): void {
            $orders = LabOrder::query()->where('organization_id', $scope->organizationId())->where('patient_bill_id', $billId)->live()
                ->where('status', LabOrderStatus::Ordered->value)->lockForUpdate()->get();

            foreach ($orders as $order) {
                $order->update(['status' => LabOrderStatus::Collected, 'collected_at' => now()]);
                $this->log($scope, 'lab.status', $order);
            }
        });
    }

    /** @return array{bill: array<string, mixed>, orders: list<array<string, mixed>>} */
    public function billScreen(OrgScope $scope, int $billId): array
    {
        $bill = PatientBill::query()->where('organization_id', $scope->organizationId())->whereNull('cancelled_at')->has('labOrders')
            ->with(['labOrders.labTest', 'labOrders.report' => fn ($query) => $query->with(['enteredBy:id,name', 'releasedBy:id,name'])])->findOrFail($billId);

        return [
            'bill' => [
                'id' => $bill->id,
                'number' => $bill->number(),
                ...$bill->only(['patient_name', 'patient_phone', 'patient_age', 'patient_gender']),
                'referred_by' => $bill->doctor_name ?? $bill->referred_by,
                'created_at' => $bill->created_at->toIso8601String(),
                'delivery_at' => $bill->delivery_at?->toIso8601String(),
                'due' => $bill->due(),
            ],
            'orders' => $bill->labOrders->map(fn (LabOrder $order): array => [
                ...self::row($order->setRelation('bill', $bill)),
                'sample' => $order->report?->sample ?? $order->labTest?->sample,
                'room' => $order->labTest?->room,
                'collected_at' => $order->collected_at?->toIso8601String(),
                'delivered_at' => $order->delivered_at?->toIso8601String(),
                'entered_by' => $order->report?->enteredBy?->name,
                'entered_at' => $order->report?->entered_at?->toIso8601String(),
                'released_by' => $order->report?->releasedBy?->name,
                'returned_reason' => $order->report?->returned_reason,
                'corrections' => count($order->report?->corrections ?? []),
            ])->all(),
        ];
    }

    /** @return Collection<int, LabOrder> */
    public function releasedOnBill(int $organizationId, int $billId): Collection
    {
        return LabOrder::query()->where('organization_id', $organizationId)->where('patient_bill_id', $billId)->reported()
            ->whereHas('report', fn (Builder $report) => $report->where('status', LabReportStatus::Released->value))
            ->with(self::RELATIONS)->oldest('id')->get();
    }

    /** @return array{ordered: int, collected: int, submitted: int, ready: int} */
    public function counts(int $organizationId): array
    {
        $live = fn (): Builder => LabOrder::query()->where('organization_id', $organizationId)->live();
        $byStatus = $live()->toBase()->groupBy('status')->selectRaw('status, COUNT(*) as total')->pluck('total', 'status');
        $submitted = $live()->whereHas('report', fn (Builder $report) => $report->where('status', LabReportStatus::Submitted->value))->count();

        return [
            'ordered' => (int) ($byStatus[LabOrderStatus::Ordered->value] ?? 0),
            'collected' => (int) ($byStatus[LabOrderStatus::Collected->value] ?? 0) - $submitted,
            'submitted' => $submitted,
            'ready' => (int) ($byStatus[LabOrderStatus::Ready->value] ?? 0),
        ];
    }

    /** @return Builder<LabOrder> */
    public function forDoctor(int $doctorId): Builder
    {
        return LabOrder::query()->reported()->whereHas('bill', fn (Builder $bill) => $bill->where('doctor_id', $doctorId));
    }

    public function doctorPage(int $doctorId, ?string $search, int $perPage = 20): LengthAwarePaginator
    {
        return $this->search($this->forDoctor($doctorId), $search)->with(['bill', 'organization:id,name'])->latest('ready_at')->latest('id')->paginate($perPage)->withQueryString();
    }

    /** @return array{total: int, unseen: int} */
    public function doctorCounts(int $doctorId): array
    {
        return ['total' => $this->forDoctor($doctorId)->count(), 'unseen' => $this->forDoctor($doctorId)->whereNull('doctor_seen_at')->count()];
    }

    /** @return Builder<LabOrder> */
    public function forPhone(string $phone): Builder
    {
        return LabOrder::query()->reported()->whereHas('bill', fn (Builder $bill) => $bill->whereIn('patient_phone', PhoneNumber::variants($phone)));
    }

    /**
     * @param  Builder<LabOrder>  $query
     * @return Builder<LabOrder>
     */
    private function search(Builder $query, ?string $search): Builder
    {
        return $query->tap(new RankedSearch($search, fn (Builder $inner, string $pattern) => $inner
            ->where('name', 'like', $pattern)
            ->orWhereHas('bill', fn (Builder $bill) => $bill->matching($pattern))));
    }

    /**
     * @template T
     *
     * @param  callable(LabOrder): T  $work
     * @return T
     */
    private function change(OrgScope $scope, int $id, callable $work): mixed
    {
        return DB::transaction(fn (): mixed => $work(LabOrder::query()->where('organization_id', $scope->organizationId())->live()->lockForUpdate()->findOrFail($id)));
    }

    private function log(OrgScope $scope, string $action, LabOrder $order): void
    {
        $this->activity->log($order->organization_id, $scope->userId, $action, $order, ['name' => $order->name, 'status' => $order->status->value]);
    }
}
