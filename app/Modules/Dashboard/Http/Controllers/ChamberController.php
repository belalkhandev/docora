<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Chambers\Data\ChamberInputData;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Hospitals\Services\HospitalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class ChamberController extends Controller
{
    public function __construct(private readonly ChamberService $chambers) {}

    public function index(DoctorScope $scope, CatalogService $catalog, HospitalService $hospitals): Response
    {
        return Inertia::render('Dashboard/Chambers/Index', [
            'chambers' => $this->chambers->list($scope->doctorId),
            ...$this->formProps($scope, $catalog, $hospitals),
        ]);
    }

    public function create(DoctorScope $scope, CatalogService $catalog, HospitalService $hospitals): Response
    {
        return Inertia::render('Dashboard/Chambers/Create', $this->formProps($scope, $catalog, $hospitals));
    }

    public function show(int $id, DoctorScope $scope, CatalogService $catalog, HospitalService $hospitals): Response
    {
        return Inertia::render('Dashboard/Chambers/Show', [
            ...$this->formProps($scope, $catalog, $hospitals),
            'chamber' => $this->chambers->find($scope->doctorId, $id),
        ]);
    }

    public function store(ChamberInputData $data, DoctorScope $scope): RedirectResponse
    {
        $created = $this->chambers->create($scope->doctorId, $data);

        return redirect()->route('dashboard.chambers.show', $created->id)->with('success', __('dashboard::messages.chamber_saved'));
    }

    public function update(int $id, ChamberInputData $data, DoctorScope $scope): RedirectResponse
    {
        $this->chambers->update($scope->doctorId, $id, $data);

        return back()->with('success', __('dashboard::messages.chamber_saved'));
    }

    public function active(int $id, Request $request, DoctorScope $scope): RedirectResponse
    {
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];

        $this->chambers->setActive($scope->doctorId, $id, (bool) $active);

        return back()->with('success', __($active ? 'dashboard::messages.chamber_on' : 'dashboard::messages.chamber_off'));
    }

    public function destroy(int $id, DoctorScope $scope): RedirectResponse
    {
        $this->chambers->delete($scope->doctorId, $id);

        return back()->with('success', __('dashboard::messages.chamber_deleted'));
    }

    private function formProps(DoctorScope $scope, CatalogService $catalog, HospitalService $hospitals): array
    {
        return [
            'areas' => $catalog->areas(),
            'hospitals' => $hospitals->options(),
            'doctor' => Doctor::query()->select(['id', 'slug', 'status'])->find($scope->doctorId),
        ];
    }
}
