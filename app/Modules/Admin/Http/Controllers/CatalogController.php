<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Catalog\Services\SpecialtyAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class CatalogController extends Controller
{
    public function __construct(private readonly SpecialtyAdminService $specialties) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Specialties/Index', [
            'specialties' => array_map(fn ($specialty): array => [
                'id' => $specialty->id,
                'name' => $specialty->name,
                'name_bn' => $specialty->name_bn,
                'doctors_count' => (int) $specialty->doctors_count,
            ], $this->specialties->all()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', 'unique:specialties,name'], 'name_bn' => ['nullable', 'string', 'max:80']]);

        $this->specialties->save(null, $data['name'], $data['name_bn'] ?? null);

        return back()->with('status', 'Specialty added.');
    }

    public function update(int $id, Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', "unique:specialties,name,{$id}"], 'name_bn' => ['nullable', 'string', 'max:80']]);

        $this->specialties->save($id, $data['name'], $data['name_bn'] ?? null);

        return back()->with('status', 'Specialty updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->specialties->delete($id);

        return back()->with('status', 'Specialty deleted.');
    }
}
