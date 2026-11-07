<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Data;

use App\Modules\Catalog\Models\Area;
use Spatie\LaravelData\Data;

final class AreaData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
        public string $city_slug,
        public string $city,
        public int $doctors_count,
        /** Area names in every language, pipe separated, for search. */
        public string $search = '',
        /** City names in every language, pipe separated, for search. */
        public string $city_search = '',
    ) {}

    public static function fromModel(Area $area): self
    {
        return new self(
            $area->slug,
            $area->localizedName(),
            $area->city->slug,
            $area->city->localizedName(),
            $area->doctors_count ?? 0,
            implode('|', array_filter([$area->name, $area->name_bn])),
            implode('|', array_filter([$area->city->name, $area->city->name_bn])),
        );
    }
}
