<?php

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Enums\RxStatus;
use Spatie\LaravelData\Attributes\Validation\BooleanType;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class RxFilterData extends Data
{
    public function __construct(
        #[Nullable, StringType, Max(100)]
        public ?string $search = null,
        #[Nullable, IntegerType]
        public ?int $chamber_id = null,
        public ?RxStatus $status = null,
        #[Nullable, BooleanType]
        public ?bool $submitted = null,
        #[Nullable, DateFormat('Y-m-d')]
        public ?string $from = null,
        #[Nullable, DateFormat('Y-m-d')]
        public ?string $to = null,
        #[IntegerType, Min(1)]
        public int $page = 1,
        #[IntegerType, Min(1), Max(50)]
        public int $per_page = 12,
    ) {}

    public static function prepareForPipeline(array $properties): array
    {
        if (isset($properties['q']) && ! isset($properties['search'])) {
            $properties['search'] = $properties['q'];
        }

        if (isset($properties['chamber']) && ! isset($properties['chamber_id'])) {
            $properties['chamber_id'] = $properties['chamber'];
        }

        if (isset($properties['submitted']) && is_string($properties['submitted'])) {
            $properties['submitted'] = filter_var($properties['submitted'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        }

        return $properties;
    }
}
