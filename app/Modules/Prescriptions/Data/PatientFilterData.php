<?php

namespace App\Modules\Prescriptions\Data;

use Spatie\LaravelData\Attributes\Validation\BooleanType;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class PatientFilterData extends Data
{
    public function __construct(
        #[Nullable, StringType, Max(100)]
        public ?string $search = null,
        #[IntegerType, Min(1)]
        public int $page = 1,
        #[IntegerType, Min(1), Max(50)]
        public int $per_page = 20,
        #[BooleanType]
        public bool $follow_up_due = false,
    ) {}

    public static function prepareForPipeline(array $properties): array
    {
        if (isset($properties['follow_up_due']) && is_string($properties['follow_up_due'])) {
            $properties['follow_up_due'] = filter_var($properties['follow_up_due'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        }

        return $properties;
    }
}
