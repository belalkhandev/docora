<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Data\MedicineInputData;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Jobs\ImportOrgMedicines;
use App\Modules\Organizations\Services\OrgCatalogService;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Prescriptions\Models\Drug;
use App\Support\Http\Paginate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class MedicineController extends Controller
{
    public function __construct(private readonly OrgCatalogService $catalog) {}

    public function index(Request $request, OrgScope $scope): Response
    {
        $filters = [
            'search' => is_string($search = $request->query('search')) ? $search : null,
            'status' => is_string($status = $request->query('status')) ? $status : null,
        ];

        $page = $this->catalog->paginate($scope, $filters['search'], $filters['status'], max(1, (int) $request->query('page', 1)));
        $page->through(fn (Drug $drug): array => [
            'id' => $drug->id,
            'brand' => $drug->brand,
            'generic' => $drug->generic,
            'form' => $drug->form,
            'strength' => $drug->strength,
            'pack' => $drug->pack,
            'price' => $drug->price,
            'company' => $drug->company,
            'is_active' => $drug->is_active,
            'display_name' => $drug->display_name,
            'for_everyone' => $drug->isForEveryone(),
        ]);

        return Inertia::render('Org/Medicines/Index', [
            'medicines' => Paginate::props($page),
            'filters' => $filters,
            'forms' => $this->catalog->forms(),
            'activeCount' => $this->catalog->count($scope->organizationId()),
            'canManage' => $scope->can(OrgPermission::MedicinesManage),
            'isPharma' => $scope->organization->type->value === 'pharma',
        ]);
    }

    public function store(MedicineInputData $data, OrgScope $scope): RedirectResponse
    {
        $this->catalog->create($scope, $data);

        return back()->with('success', 'Medicine added.');
    }

    public function update(int $id, MedicineInputData $data, OrgScope $scope): RedirectResponse
    {
        $this->catalog->update($scope, $id, $data);

        return back()->with('success', 'Medicine saved.');
    }

    public function active(Request $request, int $id, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(['active' => ['required', 'boolean']]);
        $this->catalog->setActive($scope, $id, (bool) $data['active']);

        return back()->with('success', $data['active'] ? 'Medicine switched on.' : 'Medicine switched off.');
    }

    public function destroy(int $id, OrgScope $scope): RedirectResponse
    {
        $this->catalog->delete($scope, $id);

        return back()->with('success', 'Medicine deleted.');
    }

    public function generics(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->catalog->generics(is_string($q = $request->query('q')) ? $q : null)]);
    }

    public function preview(Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate(['csv' => ['required', 'string', 'max:2000000']]);

        return response()->json(['data' => $this->catalog->preview($scope, $data['csv'])]);
    }

    public function import(Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:32']]);

        ImportOrgMedicines::dispatch($scope->organizationId(), $scope->userId, $data['token']);

        return back()->with('success', 'Import started. Your medicines appear here in a moment.');
    }
}
