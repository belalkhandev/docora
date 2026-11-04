<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Data;

use App\Modules\Catalog\Models\Specialty;
use Spatie\LaravelData\Data;

final class SpecialtyData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
        public int $doctors_count,
    ) {}

    public static function fromModel(Specialty $specialty): self
    {
        return new self($specialty->slug, $specialty->localizedName(), $specialty->doctors_count ?? 0);
    }
}
