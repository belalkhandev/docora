<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Organizations\Data\MedicineInputData;
use App\Modules\Organizations\Services\OrgCatalogService;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Services\DrugAdminService;
use App\Support\Http\Paginate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class MedicineController extends Controller
{
    public function __construct(private readonly DrugAdminService $drugs, private readonly OrgCatalogService $lists) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->trim()->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
            'owner' => $request->string('owner')->toString() ?: null,
        ];

        $page = $this->drugs->paginate($filters['search'], $filters['status'], $filters['owner'], max(1, $request->integer('page', 1)));
        $page->through(fn (Drug $drug): array => ['owner' => $drug->ownership(), ...$drug->only(['id', 'brand', 'generic', 'form', 'strength', 'pack', 'price', 'company', 'is_active', 'display_name'])]);

        return Inertia::render('Admin/Medicines/Index', [
            'medicines' => Paginate::props($page),
            'filters' => $filters,
            'forms' => $this->lists->forms(),
            'activeCount' => $this->drugs->count(),
        ]);
    }

    public function store(MedicineInputData $data): RedirectResponse
    {
        $this->drugs->create($data);

        return back()->with('status', 'Medicine added.');
    }

    public function update(int $id, MedicineInputData $data): RedirectResponse
    {
        $this->drugs->update($id, $data);

        return back()->with('status', 'Medicine saved.');
    }

    public function openToEveryone(int $id, MedicineInputData $data): RedirectResponse
    {
        $this->drugs->openToEveryone($id, $data);

        return back()->with('status', 'Medicine is now available to every doctor.');
    }

    public function active(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['active' => ['required', 'boolean']]);
        $this->drugs->setActive($id, (bool) $data['active']);

        return back()->with('status', $data['active'] ? 'Medicine switched on.' : 'Medicine switched off.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->drugs->delete($id);

        return back()->with('status', 'Medicine deleted.');
    }

    public function generics(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->lists->generics($request->string('q')->toString())]);
    }
}
