<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Data;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\AppointmentView;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class AppointmentFilterData extends Data
{
    public function __construct(
        public AppointmentView $view = AppointmentView::Today,
        #[Nullable, StringType, Max(100)]
        public ?string $search = null,
        #[Nullable, IntegerType]
        public ?int $chamber_id = null,
        public ?AppointmentStatus $status = null,
        #[IntegerType, Min(1)]
        public int $page = 1,
        #[IntegerType, Min(1), Max(100)]
        public int $per_page = 20,
    ) {}

    public static function prepareForPipeline(array $properties): array
    {
        if (isset($properties['q']) && ! isset($properties['search'])) {
            $properties['search'] = $properties['q'];
        }

        if (isset($properties['chamber']) && ! isset($properties['chamber_id'])) {
            $properties['chamber_id'] = $properties['chamber'];
        }

        return $properties;
    }
}
