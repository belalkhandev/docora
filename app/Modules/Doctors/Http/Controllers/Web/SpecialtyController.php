<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Web;

use App\Modules\Doctors\Data\DoctorSearchData;
use Illuminate\View\View;

final class SpecialtyController extends DoctorListingController
{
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
