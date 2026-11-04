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
    ) {}

    public static function fromModel(Area $area): self
    {
        return new self(
            $area->slug,
            $area->localizedName(),
            $area->city->slug,
            $area->city->localizedName(),
            $area->doctors_count ?? 0,
        );
    }
}
