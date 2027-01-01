<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Services\LabTestService;
use App\Modules\Organizations\Support\OrgScope;
use App\Support\Http\Paginate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class LabTestController extends Controller
{
    public function __construct(private readonly LabTestService $tests) {}

    public function index(Request $request, OrgScope $scope): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:120']])['search'] ?? null;
        $page = $this->tests->paginate($scope->organizationId(), $search);
        $isPathology = $scope->organization->type->can(OrgCapability::Pathology);

        return Inertia::render('Org/Lab/Tests', [
            'tests' => array_map(fn (LabTest $test): array => [
                ...$test->only(['id', 'name', 'price', 'is_active']),
                ...($isPathology ? ['code' => $test->code, 'department' => $test->department?->label(), 'report_kind' => $test->report_kind->label()] : []),
            ], $page->items()),
            'pagination' => Paginate::meta($page),
            'filters' => ['search' => $search],
            'pathology' => $isPathology,
        ]);
    }

    public function names(Request $request, OrgScope $scope): JsonResponse
    {
        return response()->json($this->tests->names($scope->organizationId(), mb_substr($request->string('q')->toString(), 0, 120)));
    }

    public function store(Request $request, OrgScope $scope): RedirectResponse
    {
        return $this->save($request, $scope, null);
    }

    public function update(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        return $this->save($request, $scope, $id);
    }

    private function save(Request $request, OrgScope $scope, ?int $id): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,1000000'],
            'is_active' => ['required', 'boolean'],
        ]);
        $this->tests->save($scope, $id, $data['name'], (float) $data['price'], (bool) $data['is_active']);

        return back();
    }
}
