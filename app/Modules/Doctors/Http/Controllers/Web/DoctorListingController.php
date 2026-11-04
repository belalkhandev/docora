<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Web;

use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Services\DoctorDirectoryService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

abstract class DoctorListingController extends Controller
{
    private const int PER_PAGE = 8;

    public function __construct(
        protected readonly DoctorDirectoryService $directory,
        protected readonly CatalogService $catalog,
        protected readonly SeoBuilder $seo,
    ) {}

    protected function listing(DoctorSearchData $filters, string $heading, string $description, array $breadcrumbs, string $canonical): View
    {
        if (! request()->has('per_page')) {
            $filters->per_page = self::PER_PAGE;
        }

        $doctors = $this->directory->search($filters);
        $page = $doctors->currentPage();

        $this->seo
            ->title($page > 1 ? "{$heading} — ".__('doctors::messages.page', ['page' => $page]) : $heading)
            ->description($description)
            ->canonical($page > 1 ? $canonical.'?page='.$page : $canonical)
            ->breadcrumbs($breadcrumbs);

        if ($filters->isFiltered() || $doctors->total() === 0) {
            $this->seo->noindex();
        }

        $areas = $this->catalog->areas();
        $specialties = $this->catalog->specialties();
        $specialtyName = collect($specialties)->firstWhere('slug', $filters->specialty)?->name;
        $areaName = collect($areas)->first(fn ($area) => $area->slug === $filters->area && ($filters->city === null || $area->city_slug === $filters->city))?->name;

        return view('doctors::index', [
            'specialtyName' => $specialtyName,
            'areaName' => $areaName,
            'nearby' => $this->nearby($filters),
            'doctors' => $doctors,
            'filters' => $filters,
            'heading' => $heading,
            'description' => $description,
            'breadcrumbs' => $breadcrumbs,
            'specialties' => $specialties,
            'areas' => $areas,
        ]);
    }

    private function nearby(DoctorSearchData $filters): array
    {
        $point = $filters->coordinates();

        if ($point === null) {
            return [];
        }

        $counts = collect($this->catalog->areas())->keyBy(fn ($area) => $area->city_slug.'/'.$area->slug);

        return Area::query()->with('city:id,slug')->whereNotNull('latitude')->get(['id', 'city_id', 'slug', 'latitude', 'longitude'])
            ->map(function (Area $area) use ($point, $counts): array {
                $data = $counts->get($area->city->slug.'/'.$area->slug);

                return [
                    'slug' => $area->slug,
                    'name' => $data->name ?? $area->slug,
                    'count' => $data->doctors_count ?? 0,
                    'km' => $this->distance($point, ['lat' => $area->latitude, 'lng' => $area->longitude]),
                ];
            })
            ->sortBy('km')->take(6)->values()->all();
    }

    private function distance(array $a, array $b): float
    {
        $rad = fn (float $degrees): float => deg2rad($degrees);
        $h = sin($rad($b['lat'] - $a['lat']) / 2) ** 2 + cos($rad($a['lat'])) * cos($rad($b['lat'])) * sin($rad($b['lng'] - $a['lng']) / 2) ** 2;

        return 2 * 6371 * asin(sqrt($h));
    }

    protected function crumbs(array $trail): array
    {
        return [
            ['name' => __('site::messages.home'), 'url' => locale_route('home')],
            ['name' => __('doctors::messages.doctors'), 'url' => locale_route('doctors.index')],
            ...$trail,
        ];
    }
}
