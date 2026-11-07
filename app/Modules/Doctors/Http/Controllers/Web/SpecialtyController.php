<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Web;

use App\Modules\Doctors\Data\DoctorSearchData;
use Illuminate\View\View;

final class SpecialtyController extends DoctorListingController
{
    private const int EXPLORER_PER_PAGE = 8;

    public function index(DoctorSearchData $filters): View
    {
        $title = ui('home.specialties.indexTitle');
        $description = ui('home.specialties.indexDescription');
        $specialties = $this->catalog->specialties();
        $areas = $this->catalog->areas();

        if (! collect($specialties)->contains('slug', $filters->specialty)) {
            $filters->specialty = null;
        }

        if (! collect($areas)->contains('slug', $filters->area)) {
            $filters->area = null;
        }

        if (! collect($areas)->contains('city_slug', $filters->city) || $filters->area !== null) {
            $filters->city = null;
        }

        $filters->q = $filters->q !== null && trim($filters->q) !== '' ? trim($filters->q) : null;
        $filters->per_page = self::EXPLORER_PER_PAGE;

        $doctors = $this->directory->search($filters);

        $this->seo
            ->title($title)
            ->description($description)
            ->breadcrumbs($this->crumbs([['name' => ui('home.specialties.indexEyebrow'), 'url' => locale_route('specialties.index')]]));

        if ($filters->isFiltered()) {
            $this->seo->noindex();
        }

        return view('doctors::specialties', [
            'specialties' => $specialties,
            'areas' => $areas,
            'doctors' => $doctors,
            'filters' => $filters,
            'title' => $title,
            'description' => $description,
        ]);
    }

    public function show(string $specialty, DoctorSearchData $filters): View
    {
        $model = $this->catalog->specialtyBySlug($specialty);
        abort_if($model === null, 404);

        $filters->specialty = $model->slug;
        $name = $model->localizedName();

        return $this->listing(
            $filters,
            __('doctors::messages.title_specialty', ['specialty' => $name]),
            __('doctors::messages.description_specialty', ['specialty' => $name]),
            $this->crumbs([['name' => $name, 'url' => locale_route('specialties.show', ['specialty' => $model->slug])]]),
            locale_route('specialties.show', ['specialty' => $model->slug]),
        );
    }

    public function city(string $specialty, string $city, DoctorSearchData $filters): View
    {
        $model = $this->catalog->specialtyBySlug($specialty);
        $cityModel = $this->catalog->cityBySlug($city);
        abort_if($model === null || $cityModel === null, 404);

        $filters->specialty = $model->slug;
        $filters->city = $cityModel->slug;
        $name = $model->localizedName();
        $place = $cityModel->localizedName();

        return $this->listing(
            $filters,
            __('doctors::messages.title_specialty_city', ['specialty' => $name, 'place' => $place]),
            __('doctors::messages.description_specialty_city', ['specialty' => $name, 'place' => $place]),
            $this->crumbs([
                ['name' => $name, 'url' => locale_route('specialties.show', ['specialty' => $model->slug])],
                ['name' => $place, 'url' => locale_route('specialties.city', ['specialty' => $model->slug, 'city' => $cityModel->slug])],
            ]),
            locale_route('specialties.city', ['specialty' => $model->slug, 'city' => $cityModel->slug]),
        );
    }
}
