<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Http\Controllers\Web;

use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Services\DoctorDirectoryService;
use App\Modules\Hospitals\Schemas\HospitalSchema;
use App\Modules\Hospitals\Services\HospitalService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class HospitalController extends Controller
{
    public function __construct(
        private readonly HospitalService $hospitals,
        private readonly SeoBuilder $seo,
    ) {}

    public function index(): View
    {
        $this->seo
            ->title(ui('hospitals.eyebrow'))
            ->description(ui('hospitals.description'))
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => ui('hospitals.eyebrow'), 'url' => locale_route('hospitals.index')],
            ]);

        $all = collect($this->hospitals->all());

        return view('hospitals::index', [
            'popular' => $all->where('featured', true)->values()->all(),
            'others' => $all->where('featured', false)->values()->all(),
            'total' => $all->count(),
        ]);
    }

    public function show(string $hospital, DoctorDirectoryService $directory): View
    {
        $data = $this->hospitals->find($hospital);
        $doctors = $directory->search(new DoctorSearchData(hospital: $data->slug, per_page: 50))->items();

        $this->seo
            ->title($data->name)
            ->description($data->about)
            ->schema(HospitalSchema::make($data))
            ->breadcrumbs([
                ['name' => __('site::messages.home'), 'url' => locale_route('home')],
                ['name' => ui('hospitals.eyebrow'), 'url' => locale_route('hospitals.index')],
                ['name' => $data->name, 'url' => $data->url],
            ]);

        return view('hospitals::show', ['hospital' => $data, 'doctors' => $doctors]);
    }
}
