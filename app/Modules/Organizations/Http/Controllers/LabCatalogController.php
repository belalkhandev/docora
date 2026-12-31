<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\LabDepartment;
use App\Modules\Organizations\Enums\LabReportKind;
use App\Modules\Organizations\Enums\LabResultKind;
use App\Modules\Organizations\Models\LabAccessory;
use App\Modules\Organizations\Models\LabTestParameter;
use App\Modules\Organizations\Services\LabTestService;
use App\Modules\Organizations\Services\PathologyCatalog;
use App\Modules\Organizations\Support\LabTestLibrary;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class LabCatalogController extends Controller
{
    private const array PRICE = ['required', 'numeric', 'decimal:0,2', 'between:0,1000000'];

    public function __construct(private readonly PathologyCatalog $catalog, private readonly LabTestService $tests) {}

    public function create(OrgScope $scope): Response
    {
        return $this->form($scope, null);
    }

    public function edit(int $id, OrgScope $scope): Response
    {
        return $this->form($scope, $id);
    }

    public function store(Request $request, OrgScope $scope): JsonResponse
    {
        return response()->json(['id' => $this->catalog->saveTest($scope, null, $this->testData($request))->id], 201);
    }

    public function update(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        return response()->json(['id' => $this->catalog->saveTest($scope, $id, $this->testData($request))->id]);
    }

    public function library(OrgScope $scope): Response
    {
        return Inertia::render('Org/Lab/Library', ['library' => $this->catalog->library($scope->organizationId())]);
    }

    public function adopt(Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate([
            'tests' => ['required', 'array', 'min:1', 'max:100'],
            'tests.*.key' => ['required', 'string', 'distinct', Rule::in(array_keys(LabTestLibrary::all()))],
            'tests.*.price' => self::PRICE,
        ], attributes: ['tests.*.price' => 'price']);

        return response()->json(['added' => $this->catalog->adopt($scope, $data['tests'])]);
    }

    public function packages(OrgScope $scope): Response
    {
        return Inertia::render('Org/Lab/Packages', [
            'packages' => $this->catalog->packages($scope->organizationId()),
            'tests' => $this->tests->offered($scope->organizationId()),
        ]);
    }

    public function savePackage(Request $request, OrgScope $scope, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => self::PRICE,
            'is_active' => ['required', 'boolean'],
            'test_ids' => ['required', 'array', 'min:1', 'max:50'],
            'test_ids.*' => ['integer', 'distinct'],
        ], ['test_ids.required' => 'Pick at least one test.']);
        $this->catalog->savePackage($scope, $id, $data['name'], (float) $data['price'], (bool) $data['is_active'], $data['test_ids']);

        return back();
    }

    public function accessories(OrgScope $scope): Response
    {
        return Inertia::render('Org/Lab/Accessories', ['accessories' => $this->catalog->accessories($scope->organizationId())]);
    }

    public function saveAccessory(Request $request, OrgScope $scope, ?int $id = null): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'price' => self::PRICE, 'is_active' => ['required', 'boolean']]);
        $this->catalog->saveAccessory($scope, $id, $data['name'], (float) $data['price'], (bool) $data['is_active']);

        return back();
    }

    private function form(OrgScope $scope, ?int $id): Response
    {
        $test = $id === null ? null : $this->catalog->test($scope, $id);

        return Inertia::render('Org/Lab/TestForm', [
            'test' => $test === null ? null : [
                ...$test->only(['id', 'name', 'price', 'is_active', 'code', 'sample', 'room', 'report_hours', 'findings_template', 'note']),
                'department' => $test->department?->value,
                'report_kind' => $test->report_kind->value,
                'accessory_ids' => $test->accessories->pluck('id')->all(),
                'parameters' => $test->parameters->map(fn (LabTestParameter $parameter): array => [
                    ...$parameter->only(['id', 'section', 'name', 'unit', 'low', 'high', 'female_low', 'female_high', 'normal_text', 'reference']),
                    'kind' => $parameter->kind->value,
                    'choices' => $parameter->choices ?? [],
                ])->all(),
            ],
            'departments' => self::options(LabDepartment::cases()),
            'reportKinds' => self::options(LabReportKind::cases()),
            'resultKinds' => self::options(LabResultKind::cases()),
            'accessories' => array_values(array_filter($this->catalog->accessories($scope->organizationId()), fn (array $accessory): bool => $accessory['is_active'] || ($test?->accessories->contains(fn (LabAccessory $own): bool => $own->id === $accessory['id']) ?? false))),
        ]);
    }

    /** @return array<string, mixed> */
    private function testData(Request $request): array
    {
        $limit = ['nullable', 'numeric', 'decimal:0,4', 'between:-999999999,999999999'];

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => self::PRICE,
            'is_active' => ['required', 'boolean'],
            'code' => ['nullable', 'string', 'max:20'],
            'department' => ['nullable', Rule::enum(LabDepartment::class)],
            'sample' => ['nullable', 'string', 'max:60'],
            'room' => ['nullable', 'string', 'max:60'],
            'report_hours' => ['nullable', 'integer', 'between:1,1440'],
            'report_kind' => ['required', Rule::enum(LabReportKind::class)],
            'findings_template' => ['nullable', 'string', 'max:10000'],
            'note' => ['nullable', 'string', 'max:2000'],
            'accessory_ids' => ['array', 'max:20'],
            'accessory_ids.*' => ['integer', 'distinct'],
            'parameters' => ['array', 'max:100', 'required_if:report_kind,values'],
            'parameters.*.id' => ['nullable', 'integer', 'distinct'],
            'parameters.*.section' => ['nullable', 'string', 'max:80'],
            'parameters.*.name' => ['required', 'string', 'max:120'],
            'parameters.*.kind' => ['required', Rule::enum(LabResultKind::class)],
            'parameters.*.unit' => ['nullable', 'string', 'max:30'],
            'parameters.*.low' => $limit,
            'parameters.*.high' => $limit,
            'parameters.*.female_low' => $limit,
            'parameters.*.female_high' => $limit,
            'parameters.*.choices' => ['nullable', 'array', 'max:30', 'required_if:parameters.*.kind,choice'],
            'parameters.*.choices.*' => ['string', 'max:60'],
            'parameters.*.normal_text' => ['nullable', 'string', 'max:60'],
            'parameters.*.reference' => ['nullable', 'string', 'max:160'],
        ], ['parameters.required_if' => 'Add at least one result line.', 'parameters.*.choices.required_if' => 'Write the choices.'], [
            'parameters.*.name' => 'name', 'parameters.*.low' => 'lowest value', 'parameters.*.high' => 'highest value', 'parameters.*.unit' => 'unit',
        ]);
    }

    /**
     * @param  list<LabDepartment|LabReportKind|LabResultKind>  $cases
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $cases): array
    {
        return array_map(fn (LabDepartment|LabReportKind|LabResultKind $case): array => ['value' => $case->value, 'label' => $case->label()], $cases);
    }
}
