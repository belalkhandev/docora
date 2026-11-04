<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Web;

use App\Modules\Doctors\Data\DoctorSearchData;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class DoctorIndexController extends DoctorListingController
{
    public function __invoke(DoctorSearchData $filters): View|RedirectResponse
    {
        if ($redirect = $this->canonicalRedirect($filters)) {
            return $redirect;
        }

        return $this->listing(
            $filters,
            __('doctors::messages.title_all'),
            __('doctors::messages.description_all'),
            $this->crumbs([]),
            locale_route('doctors.index'),
        );
    }

    private function canonicalRedirect(DoctorSearchData $filters): ?RedirectResponse
    {
        $extra = request()->except(['specialty', 'area', 'city', 'page']);

        if ($extra !== []) {
            return null;
        }

        if ($filters->specialty !== null && $filters->area === null && $filters->city === null) {
            return redirect()->to(locale_route('specialties.show', ['specialty' => $filters->specialty]), 301);
        }

        if ($filters->area !== null && $filters->specialty === null) {
            $area = $this->catalog->areas();
            $match = collect($area)->first(fn ($item) => $item->slug === $filters->area && ($filters->city === null || $item->city_slug === $filters->city));

            return $match
                ? redirect()->to(locale_route('areas.show', ['city' => $match->city_slug, 'area' => $match->slug]), 301)
                : null;
        }

        return null;
    }
}
