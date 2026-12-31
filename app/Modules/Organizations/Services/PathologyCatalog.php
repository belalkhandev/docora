<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Enums\LabDepartment;
use App\Modules\Organizations\Enums\LabReportKind;
use App\Modules\Organizations\Enums\LabResultKind;
use App\Modules\Organizations\Models\LabAccessory;
use App\Modules\Organizations\Models\LabPackage;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Support\LabTestLibrary;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class PathologyCatalog
{
    private const array DETAILS = ['code', 'department', 'sample', 'room', 'report_hours', 'report_kind', 'findings_template', 'note'];

    private const array PARAMETER = ['section', 'name', 'kind', 'unit', 'low', 'high', 'female_low', 'female_high', 'choices', 'normal_text', 'reference'];

    public function __construct(private LabTestService $tests, private OrgActivityLogger $activity) {}

    public function test(OrgScope $scope, int $id): LabTest
    {
        return LabTest::query()->where('organization_id', $scope->organizationId())->with(['parameters', 'accessories:id'])->findOrFail($id);
    }

    /** @param  array<string, mixed>  $data */
    public function saveTest(OrgScope $scope, ?int $id, array $data): LabTest
    {
        $accessories = $this->own(LabAccessory::class, $scope, $data['accessory_ids'] ?? [], 'accessory_ids');

        return DB::transaction(function () use ($scope, $id, $data, $accessories): LabTest {
            $test = $this->tests->save($scope, $id, $data['name'], (float) $data['price'], (bool) $data['is_active']);
            $test->update(array_intersect_key($data, array_flip(self::DETAILS)));
            $this->syncParameters($test, $test->report_kind === LabReportKind::Values ? $data['parameters'] ?? [] : []);
            $test->accessories()->sync($accessories);

            return $test;
        });
    }

    /** @return array{departments: list<array{value: string, label: string}>, tests: list<array{id: int, code: ?string, department: ?string, sample: ?string, report_hours: ?int}>, accessories: list<array{test_id: int, items: list<array{id: int, name: string, price: float}>}>, packages: list<array{id: int, name: string, price: float, tests: list<array{id: int, name: string}>}>} */
    public function billing(int $organizationId): array
    {
        $tests = LabTest::query()->where('organization_id', $organizationId)->where('is_active', true)->get(['id', 'code', 'department', 'sample', 'report_hours']);

        return [
            'departments' => collect(LabDepartment::cases())->filter(fn (LabDepartment $department): bool => $tests->contains('department', $department))
                ->map(fn (LabDepartment $department): array => ['value' => $department->value, 'label' => $department->label()])->values()->all(),
            'tests' => $tests->map(fn (LabTest $test): array => [...$test->only(['id', 'code', 'sample', 'report_hours']), 'department' => $test->department?->value])->all(),
            'accessories' => $this->accessoriesByTest($organizationId),
            'packages' => LabPackage::query()->where('organization_id', $organizationId)->where('is_active', true)->with('tests:id,name')->orderBy('name')->get()
                ->map(fn (LabPackage $package): array => [
                    ...$package->only(['id', 'name', 'price']),
                    'tests' => $package->tests->map(fn (LabTest $test): array => $test->only(['id', 'name']))->all(),
                ])->all(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function accessories(int $organizationId): array
    {
        return LabAccessory::query()->where('organization_id', $organizationId)->orderByDesc('is_active')->orderBy('name')->get()
            ->map(fn (LabAccessory $accessory): array => $accessory->only(['id', 'name', 'price', 'is_active']))->all();
    }

    /** @return list<array<string, mixed>> */
    public function packages(int $organizationId): array
    {
        return LabPackage::query()->where('organization_id', $organizationId)->with('tests:id,name,price')->orderByDesc('is_active')->orderBy('name')->get()
            ->map(fn (LabPackage $package): array => [
                ...$package->only(['id', 'name', 'price', 'is_active']),
                'tests' => $package->tests->map(fn (LabTest $test): array => $test->only(['id', 'name', 'price']))->all(),
            ])->all();
    }

    public function saveAccessory(OrgScope $scope, ?int $id, string $name, float $price, bool $active): void
    {
        $accessory = $id === null ? new LabAccessory(['organization_id' => $scope->organizationId()]) : LabAccessory::query()->where('organization_id', $scope->organizationId())->findOrFail($id);
        $this->store($accessory, $name, $price, $active);
        $this->activity->log($scope->organizationId(), $scope->userId, 'lab.accessory_saved', $accessory, ['name' => $accessory->name, 'price' => $accessory->price]);
    }

    /** @param  list<int>  $testIds */
    public function savePackage(OrgScope $scope, ?int $id, string $name, float $price, bool $active, array $testIds): void
    {
        $tests = $this->own(LabTest::class, $scope, $testIds, 'test_ids');

        DB::transaction(function () use ($scope, $id, $name, $price, $active, $tests): void {
            $package = $id === null ? new LabPackage(['organization_id' => $scope->organizationId()]) : LabPackage::query()->where('organization_id', $scope->organizationId())->findOrFail($id);
            $this->store($package, $name, $price, $active);
            $package->tests()->sync($tests);
            $this->activity->log($scope->organizationId(), $scope->userId, 'lab.package_saved', $package, ['name' => $package->name, 'price' => $package->price]);
        });
    }

    /** @return list<array<string, mixed>> */
    public function library(int $organizationId): array
    {
        $own = LabTest::query()->where('organization_id', $organizationId)->withCount('parameters')->get()->keyBy(fn (LabTest $test): string => mb_strtolower($test->name));

        return array_values(array_map(function (string $key, array $entry) use ($own): array {
            $test = $own->get(mb_strtolower($entry['name']));

            return [
                'key' => $key,
                'name' => $entry['name'],
                'department' => $entry['department']->label(),
                'sample' => $entry['sample'],
                'parameters' => array_column($entry['parameters'], 'name'),
                'price' => $test?->price,
                'state' => match (true) {
                    $test === null => 'new',
                    $this->isBare($test) => 'bare',
                    default => 'have',
                },
            ];
        }, array_keys(LabTestLibrary::all()), LabTestLibrary::all()));
    }

    /** @param  list<array{key: string, price: float|int|string}>  $chosen */
    public function adopt(OrgScope $scope, array $chosen): int
    {
        $library = LabTestLibrary::all();

        return DB::transaction(function () use ($scope, $chosen, $library): int {
            $added = 0;

            foreach ($chosen as $choice) {
                $entry = $library[$choice['key']];
                $test = LabTest::query()->where('organization_id', $scope->organizationId())->where('name', $entry['name'])->withCount('parameters')->first();

                if ($test !== null && ! $this->isBare($test)) {
                    continue;
                }

                $this->saveTest($scope, $test?->id, [
                    ...$entry,
                    'price' => $choice['price'],
                    'is_active' => true,
                    'accessory_ids' => $test?->accessories()->pluck('lab_accessories.id')->all() ?? [],
                ]);
                $added++;
            }

            return $added;
        });
    }

    private function isBare(LabTest $test): bool
    {
        return $test->report_kind === LabReportKind::File && $test->parameters_count === 0;
    }

    /** @param  array<int, array<string, mixed>>  $parameters */
    private function syncParameters(LabTest $test, array $parameters): void
    {
        ksort($parameters);
        $existing = $test->parameters()->get()->keyBy('id');
        $kept = [];

        foreach (array_values($parameters) as $position => $parameter) {
            $kind = $parameter['kind'] instanceof LabResultKind ? $parameter['kind'] : LabResultKind::from($parameter['kind']);
            $isNumber = $kind === LabResultKind::Number;
            $values = [
                ...array_fill_keys(self::PARAMETER, null),
                ...array_intersect_key($parameter, array_flip(self::PARAMETER)),
                'kind' => $kind,
                'position' => $position,
            ];

            foreach ($isNumber ? ['choices', 'normal_text'] : ['low', 'high', 'female_low', 'female_high'] as $unused) {
                $values[$unused] = null;
            }

            if ($kind !== LabResultKind::Choice) {
                $values['choices'] = null;
            }

            $row = $existing->get($parameter['id'] ?? null) ?? $test->parameters()->make();
            $row->fill($values)->save();
            $kept[] = $row->id;
        }

        $test->parameters()->whereNotIn('id', $kept)->delete();
    }

    /** @return list<array{test_id: int, items: list<array{id: int, name: string, price: float}>}> */
    private function accessoriesByTest(int $organizationId): array
    {
        return LabTest::query()->where('organization_id', $organizationId)->where('is_active', true)
            ->with(['accessories' => fn ($query) => $query->where('is_active', true)])->get(['id'])
            ->filter(fn (LabTest $test): bool => $test->accessories->isNotEmpty())
            ->map(fn (LabTest $test): array => ['test_id' => $test->id, 'items' => $test->accessories->map(fn (LabAccessory $accessory): array => $accessory->only(['id', 'name', 'price']))->all()])
            ->values()->all();
    }

    private function store(LabAccessory|LabPackage $model, string $name, float $price, bool $active): void
    {
        try {
            $model->fill(['name' => trim($name), 'price' => round($price, 2), 'is_active' => $active])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'This name is already in your list.']);
        }
    }

    /**
     * @param  class-string<LabTest|LabAccessory>  $model
     * @param  list<int|string>  $ids
     * @return list<int>
     */
    private function own(string $model, OrgScope $scope, array $ids, string $field): array
    {
        $ids = array_values(array_unique(array_map(intval(...), $ids)));

        if ($model::query()->where('organization_id', $scope->organizationId())->whereIn('id', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages([$field => 'Pick from your own list.']);
        }

        return $ids;
    }
}
