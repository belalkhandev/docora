<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Billed lab tests on their way to a report. Report files are private: the organization's lab, the doctor who ordered
 * the test and the patient's own phone are the only ways to one.
 */
final readonly class LabOrderService
{
    public function __construct(private OrgActivityLogger $activity) {}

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
        ];
    }

    public function paginate(int $organizationId, ?string $search, ?string $status, int $perPage = 25): LengthAwarePaginator
    {
        return $this->search(LabOrder::query()->where('organization_id', $organizationId)->live(), $search)
            ->when($status === null, fn (Builder $query) => $query->where('status', '!=', LabOrderStatus::Delivered->value))
            ->when($status !== null && $status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->with('bill')->latest('id')->paginate($perPage)->withQueryString();
    }

    public function forOrganization(int $organizationId, int $id): LabOrder
    {
        return LabOrder::query()->where('organization_id', $organizationId)->live()->with('bill')->findOrFail($id);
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

    public function file(LabOrder $order): StreamedResponse
    {
        $path = (string) $order->report_path;
        abort_unless($order->status->hasReport() && $path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, Str::slug("{$order->name} {$order->bill->number()}").'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
        $search = trim((string) $search);
        $like = '%'.addcslashes($search, '%_\\').'%';

        return $query->when($search !== '', fn (Builder $outer) => $outer->where(fn (Builder $inner) => $inner
            ->where('name', 'like', $like)
            ->orWhereHas('bill', fn (Builder $bill) => $bill->where(fn (Builder $match) => $match->matching($search)))));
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
