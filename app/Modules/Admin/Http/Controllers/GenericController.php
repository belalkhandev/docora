<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Prescriptions\Data\GenericInputData;
use App\Modules\Prescriptions\Models\DrugGeneric;
use App\Modules\Prescriptions\Services\GenericAdminService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class GenericController extends Controller
{
    public function __construct(private readonly GenericAdminService $generics) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString() ?: null;

        return Inertia::render('Admin/Generics/Index', [
            'generics' => Paginate::props($this->generics->paginate($search, max(1, $request->integer('page', 1)))),
            'sectionNames' => DrugGeneric::SECTIONS,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(GenericInputData $data): RedirectResponse
    {
        $this->generics->save(null, $data);

        return back()->with('status', 'Generic added.');
    }

    public function update(int $id, GenericInputData $data): RedirectResponse
    {
        $this->generics->save($id, $data);

        return back()->with('status', 'Generic saved.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->generics->delete($id);

        return back()->with('status', 'Generic deleted.');
    }
}
