<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Hospitals\Data\HospitalInputData;
use App\Modules\Hospitals\Models\Hospital;
use App\Modules\Hospitals\Services\HospitalAdminService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class HospitalController extends Controller
{
    public function __construct(private readonly HospitalAdminService $hospitals) {}

    public function index(Request $request, SeoBuilder $seo): View
    {
        $seo->title('Hospitals')->noindex();

        return view('admin::hospitals.index', [
            'hospitals' => $this->hospitals->paginate($request->query('search'), max(1, (int) $request->query('page', 1)))->withQueryString(),
        ]);
    }

    public function create(CatalogService $catalog, SeoBuilder $seo): View
    {
        $seo->title('New hospital')->noindex();

        return view('admin::hospitals.form', ['hospital' => null, 'areas' => $catalog->areas()]);
    }

    public function store(HospitalInputData $data): RedirectResponse
    {
        $this->hospitals->save(null, $data);

        return redirect()->route('admin.hospitals.index')->with('status', 'Hospital created.');
    }

    public function edit(int $id, CatalogService $catalog, SeoBuilder $seo): View
    {
        $seo->title('Edit hospital')->noindex();

        return view('admin::hospitals.form', [
            'hospital' => Hospital::query()->with(['area:id,slug', 'city:id,slug'])->findOrFail($id),
            'areas' => $catalog->areas(),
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
}
