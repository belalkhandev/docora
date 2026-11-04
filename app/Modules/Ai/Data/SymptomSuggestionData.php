<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

use App\Modules\Catalog\Data\SpecialtyData;
use App\Modules\Doctors\Data\DoctorSummaryData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

final class SymptomSuggestionData extends Data
{
    public function __construct(
        public SpecialtyData $specialty,
        public string $summary,
        public string $urgency,
        public array $advice,
        #[DataCollectionOf(DoctorSummaryData::class)]
        public array $doctors,
        public string $source,
    ) {}
}
