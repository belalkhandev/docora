<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Hospitals\Data\HospitalInputData;
use App\Modules\Hospitals\Models\Hospital;
use App\Modules\Hospitals\Services\HospitalAdminService;
use App\Support\Http\Paginate;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class HospitalController extends Controller
{
    public function __construct(private readonly HospitalAdminService $hospitals) {}

    public function index(Request $request): Response
    {
        $search = $request->query('search');

        $page = $this->hospitals->paginate($search, max(1, (int) $request->query('page', 1)));
        $page->through($this->summary(...));

        return Inertia::render('Admin/Hospitals/Index', [
            'hospitals' => Paginate::props($page),
            'filters' => ['search' => is_string($search) ? $search : null],
        ]);
    }

    public function create(CatalogService $catalog): Response
    {
        return Inertia::render('Admin/Hospitals/Form', ['hospital' => null, 'areas' => $this->areaOptions($catalog)]);
    }

    public function store(HospitalInputData $data): RedirectResponse
    {
        $this->hospitals->save(null, $data);

        return redirect()->route('admin.hospitals.index')->with('status', 'Hospital created.');
    }

    public function edit(int $id, CatalogService $catalog): Response
    {
        $hospital = Hospital::query()->with(['area:id,slug', 'city:id,slug'])->findOrFail($id);

        return Inertia::render('Admin/Hospitals/Form', [
            'hospital' => [
                'id' => $hospital->id,
                'name' => $hospital->name,
                'name_bn' => $hospital->name_bn,
                'ownership' => $hospital->ownership,
                'area' => $hospital->area->slug,
                'address' => $hospital->address,
                'phone' => $hospital->phone,
                'emergency_phone' => $hospital->emergency_phone,
                'website' => $hospital->website,
                'established' => $hospital->established,
                'beds' => $hospital->beds,
                'about' => RichText::html($hospital->about),
                'about_bn' => RichText::html($hospital->about_bn),
                'departments' => implode(', ', $hospital->departments ?? []),
                'featured' => (bool) $hospital->featured,
            ],
            'areas' => $this->areaOptions($catalog),
        ]);
    }

    public function update(int $id, HospitalInputData $data): RedirectResponse
    {
        $this->hospitals->save($id, $data);

        return redirect()->route('admin.hospitals.index')->with('status', 'Hospital updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->hospitals->delete($id);

        return back()->with('status', 'Hospital deleted.');
    }

    /** @return list<array{slug: string, label: string}> */
    private function areaOptions(CatalogService $catalog): array
    {
        return array_map(fn ($area): array => ['slug' => $area->slug, 'label' => "{$area->name}, {$area->city}"], $catalog->areas());
    }

    /** @return array<string, mixed> */
    private function summary(Hospital $hospital): array
    {
        return [
            'id' => $hospital->id,
            'name' => $hospital->name,
            'featured' => (bool) $hospital->featured,
            'area' => $hospital->area->name,
            'city' => $hospital->city->name,
            'ownership' => $hospital->ownership,
        ];
    }
}
