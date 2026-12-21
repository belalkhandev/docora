<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Prescriptions\Data\CatalogTermInputData;
use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Services\CatalogTermService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class CatalogTermController extends Controller
{
    public function __construct(private readonly CatalogTermService $terms) {}

    public function index(Request $request, CatalogKind $kind = CatalogKind::Investigation): Response
    {
        $search = $request->string('search')->trim()->toString() ?: null;
        $owner = $request->string('owner')->toString() ?: null;

        return Inertia::render('Admin/Catalog/Index', [
            'kind' => $kind->value,
            'kinds' => array_map(fn (CatalogKind $item): array => ['value' => $item->value, 'label' => $item->plural()], CatalogKind::managed()),
            'items' => Paginate::props($this->terms->paginate($kind, null, $search, max(1, $request->integer('page', 1)), $owner)),
            'filters' => ['search' => $search, 'owner' => $owner],
        ]);
    }

    public function store(CatalogKind $kind, CatalogTermInputData $data): RedirectResponse
    {
        $this->terms->create($kind, null, $data);

        return back()->with('status', 'Item added.');
    }

    public function update(CatalogKind $kind, int $id, CatalogTermInputData $data): RedirectResponse
    {
        $this->terms->update($kind, null, $id, $data);

        return back()->with('status', 'Item saved.');
    }

    public function openToEveryone(CatalogKind $kind, int $id): RedirectResponse
    {
        $this->terms->openToEveryone($kind, $id);

        return back()->with('status', 'Item is now available to every doctor.');
    }

    public function destroy(CatalogKind $kind, int $id): RedirectResponse
    {
        $this->terms->delete($kind, null, $id);

        return back()->with('status', 'Item deleted.');
    }
}
