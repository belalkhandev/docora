<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Data;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\AppointmentView;
use App\Modules\Appointments\Enums\VisitType;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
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
        public ?VisitType $visit_type = null,
        #[Nullable, DateFormat('Y-m-d')]
        public ?string $from = null,
        #[Nullable, DateFormat('Y-m-d')]
        public ?string $to = null,
        #[IntegerType, Min(1)]
        public int $page = 1,
        #[IntegerType, Min(1), Max(100)]
        public int $per_page = 20,
        #[Nullable, IntegerType]
        public ?int $doctor_id = null,
    ) {}

    public function hasDateRange(): bool
    {
        return $this->from !== null || $this->to !== null;
    }

    public function range(): array
    {
        if ($this->from !== null && $this->to !== null && $this->from > $this->to) {
            return [$this->to, $this->from];
        }

        return [$this->from, $this->to];
    }

    public static function prepareForPipeline(array $properties): array
    {
        if (isset($properties['q']) && ! isset($properties['search'])) {
            $properties['search'] = $properties['q'];
        }

        if (isset($properties['chamber']) && ! isset($properties['chamber_id'])) {
            $properties['chamber_id'] = $properties['chamber'];
        }

        if (isset($properties['doctor']) && ! isset($properties['doctor_id'])) {
            $properties['doctor_id'] = $properties['doctor'];
        }

        return $properties;
    }
}
