<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Desktop\Services\SyncService;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Models\OrganizationActivity;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Prescriptions\Models\Catalog\Investigation;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/** The tests an organization offers and what each costs. A test is switched off, never deleted, so old bills keep their source. */
final readonly class LabTestService
{
    public function __construct(private OrgActivityLogger $activity) {}

    public function paginate(int $organizationId, ?string $search, int $perPage = 25): LengthAwarePaginator
    {
        return LabTest::query()
            ->where('organization_id', $organizationId)
            ->when($search, fn ($query, string $term) => $query->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('is_active')->orderBy('name')
            ->paginate($perPage)->withQueryString();
    }

    /** @return list<array{id: int, name: string, price: float}> */
    public function offered(int $organizationId): array
    {
        return LabTest::query()->where('organization_id', $organizationId)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'price'])
            ->map(fn (LabTest $test): array => $test->only(['id', 'name', 'price']))->all();
    }

    /**
     * What a test cost in the days before a moment, for a computer that has not heard of a new price yet.
     *
     * @return list<float>
     */
    public function pricesBefore(LabTest $test, CarbonImmutable $moment): array
    {
        $changes = fn () => OrganizationActivity::query()->where('organization_id', $test->organization_id)->whereIn('action', ['lab.test_added', 'lab.test_updated'])->where('target_type', class_basename($test))->where('target_id', $test->id);
        $from = $moment->subDays(SyncService::OFFLINE_DAYS);

        return $changes()->where('created_at', '>=', $from)->get()->toBase()
            ->push($changes()->where('created_at', '<', $from)->latest('id')->first())->filter()
            ->map(fn (OrganizationActivity $change): float => (float) ($change->meta['price'] ?? 0))
            ->push($test->price)->unique()->values()->all();
    }

    /**
     * Test names doctors pick while prescribing. Using the same name lets a prescribed test find its price.
     *
     * @return list<string>
     */
    public function names(int $organizationId, string $term): array
    {
        $term = trim($term);

        return $term === '' ? [] : Investigation::query()
            ->where(fn ($query) => $query->where('organization_id', $organizationId)->orWhere(fn ($shared) => $shared->whereNull('organization_id')->whereNull('doctor_id')))
            ->where('en', 'like', '%'.addcslashes($term, '%_\\').'%')
            ->orderByRaw('CHAR_LENGTH(en)')->limit(10)->pluck('en')->all();
    }

    public function save(OrgScope $scope, ?int $id, string $name, float $price, bool $active): LabTest
    {
        $test = $id === null
            ? new LabTest(['organization_id' => $scope->organizationId()])
            : LabTest::query()->where('organization_id', $scope->organizationId())->findOrFail($id);

        try {
            $test->fill(['name' => trim($name), 'price' => round($price, 2), 'is_active' => $active])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'This test is already in your list.']);
        }

        if ($test->wasRecentlyCreated || $test->wasChanged()) {
            $this->activity->log($scope->organizationId(), $scope->userId, $id === null ? 'lab.test_added' : 'lab.test_updated', $test, ['name' => $test->name, 'price' => $test->price]);
        }

        return $test;
    }
}
