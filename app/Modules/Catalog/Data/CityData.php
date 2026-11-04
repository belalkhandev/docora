<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Data;

use App\Modules\Catalog\Models\City;
use Spatie\LaravelData\Data;

final class CityData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
    ) {}

    public static function fromModel(City $city): self
    {
        return new self($city->slug, $city->localizedName());
    }
}
