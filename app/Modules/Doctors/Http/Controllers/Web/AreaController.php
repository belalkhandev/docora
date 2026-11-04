<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Web;

use App\Modules\Doctors\Data\DoctorSearchData;
use Illuminate\View\View;

final class AreaController extends DoctorListingController
{
    public function show(string $city, string $area, DoctorSearchData $filters): View
    {
        $model = $this->catalog->areaBySlug($city, $area);
        abort_if($model === null, 404);

        $filters->city = $model->city->slug;
        $filters->area = $model->slug;
        $name = $model->localizedName();
        $cityName = $model->city->localizedName();
        $url = locale_route('areas.show', ['city' => $model->city->slug, 'area' => $model->slug]);

        return $this->listing(
            $filters,
            __('doctors::messages.title_area', ['area' => $name, 'city' => $cityName]),
            __('doctors::messages.description_area', ['area' => $name, 'city' => $cityName]),
            $this->crumbs([['name' => "{$name}, {$cityName}", 'url' => $url]]),
            $url,
        );
    }
}
