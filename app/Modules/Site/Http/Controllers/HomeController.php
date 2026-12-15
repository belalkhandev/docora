<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Services\DoctorDirectoryService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class HomeController extends Controller
{
    private const int FEATURED_DOCTORS = 12;

    private const int NEWEST_DOCTORS = 8;

    public function __invoke(
        Request $request,
        SeoBuilder $seo,
        CatalogService $catalog,
        DoctorDirectoryService $doctors,
    ): View {
        $seo->description(ui('home.hero.description'));

        $near = $this->near((string) $request->cookie('mp_near'));
        $areas = collect($catalog->areas())->sortByDesc('doctors_count')->values()->all();
        $featured = $doctors->search(new DoctorSearchData(near: $near, per_page: self::FEATURED_DOCTORS));

        return view('site::home', [
            'areas' => $areas,
            'specialties' => $catalog->specialties(),
            'featured' => $featured,
            'newest' => $doctors->newest(self::NEWEST_DOCTORS),
            'near' => $near !== null,
            'centres' => Area::query()->whereNotNull('latitude')->get(['latitude', 'longitude'])
                ->map(fn (Area $area): array => ['lat' => $area->latitude, 'lng' => $area->longitude])->all(),
        ]);
    }

    private function near(string $value): ?string
    {
        return preg_match('/^-?\d{1,2}(\.\d+)?,-?\d{1,3}(\.\d+)?$/', $value) === 1 ? $value : null;
    }
}
