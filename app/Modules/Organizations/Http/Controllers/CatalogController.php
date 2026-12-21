<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Services\OrgActivityLogger;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Prescriptions\Data\CatalogTermInputData;
use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Services\CatalogTermService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class CatalogController extends Controller
{
    public function __construct(private readonly CatalogTermService $terms, private readonly OrgActivityLogger $activity) {}

    public function index(Request $request, OrgScope $scope, CatalogKind $kind = CatalogKind::Investigation): Response
    {
        $search = $request->string('search')->trim()->toString() ?: null;

        return Inertia::render('Org/Catalog/Index', [
            'kind' => $kind->value,
            'kinds' => array_map(fn (CatalogKind $item): array => ['value' => $item->value, 'label' => $item->plural()], CatalogKind::managed()),
            'items' => Paginate::props($this->terms->paginate($kind, $scope->organizationId(), $search, max(1, $request->integer('page', 1)))),
            'filters' => ['search' => $search],
            'canManage' => $scope->can(OrgPermission::CatalogManage),
        ]);
    }

    public function store(CatalogKind $kind, CatalogTermInputData $data, OrgScope $scope): RedirectResponse
    {
        $item = $this->terms->create($kind, $scope->organizationId(), $data);
        $this->activity->log($scope->organizationId(), $scope->userId, 'catalog.added', $item, ['name' => $item->label()]);

        return back()->with('success', 'Item added.');
    }

    public function update(CatalogKind $kind, int $id, CatalogTermInputData $data, OrgScope $scope): RedirectResponse
    {
        $item = $this->terms->update($kind, $scope->organizationId(), $id, $data);
        $this->activity->log($scope->organizationId(), $scope->userId, 'catalog.updated', $item, ['name' => $item->label()]);

        return back()->with('success', 'Item saved.');
    }

    public function destroy(CatalogKind $kind, int $id, OrgScope $scope): RedirectResponse
    {
        $name = $this->terms->delete($kind, $scope->organizationId(), $id);
        $this->activity->log($scope->organizationId(), $scope->userId, 'catalog.deleted', null, ['name' => $name]);

        return back()->with('success', 'Item deleted.');
    }
}
