<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Data;

use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class DoctorSearchData extends Data
{
    public const array SORTS = ['rating', 'experience', 'fee', 'distance'];

    public function __construct(
        #[Nullable, StringType, Max(100)]
        public ?string $q = null,
        #[Nullable, StringType, Max(80)]
        public ?string $specialty = null,
        #[Nullable, StringType, Max(80)]
        public ?string $city = null,
        #[Nullable, StringType, Max(80)]
        public ?string $area = null,
        #[Nullable, StringType, Max(120)]
        public ?string $hospital = null,
        #[Nullable, Regex('/^-?\d{1,2}(\.\d+)?,-?\d{1,3}(\.\d+)?$/')]
        public ?string $near = null,
        #[Nullable, Numeric, Min(1), Max(200)]
        public ?float $radius_km = null,
        #[Nullable, In(self::SORTS)]
        public ?string $sort = null,
        #[IntegerType, Min(1)]
        public int $page = 1,
        #[IntegerType, Min(1), Max(50)]
        public int $per_page = 12,
    ) {}

    public function coordinates(): ?array
    {
        if ($this->near === null) {
            return null;
        }

        [$lat, $lng] = array_map('floatval', explode(',', $this->near));

        return ['lat' => $lat, 'lng' => $lng];
    }

    public function isFiltered(): bool
    {
        return $this->q !== null || $this->near !== null || $this->sort !== null || $this->radius_km !== null;
    }
}
