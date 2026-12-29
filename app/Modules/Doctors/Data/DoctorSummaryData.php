<?php

namespace App\Modules\Doctors\Data;

use App\Modules\Catalog\Data\AreaData;
use App\Modules\Catalog\Data\SpecialtyData;
use App\Modules\Doctors\Models\Doctor;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

final class DoctorSummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $initials,
        #[DataCollectionOf(SpecialtyData::class)]
        public array $specialties,
        public string $degrees,
        public ?string $headline,
        public ?string $photo_url,
        public float $rating,
        public int $reviews_count,
        public int $years_of_experience,
        public string $currency,
        public ?int $min_fee,
        #[DataCollectionOf(AreaData::class)]
        public array $areas,
        public ?string $city,
        public array $visits,
        public array $social,
        public ?float $distance_km,
        public string $url,
        public bool $accepts_appointments = true,
        public bool $is_claimed = true,
        public ?string $call_phone = null,
    ) {}

    public static function fromModel(Doctor $doctor): self
    {
        $chambers = $doctor->activeChambers;
        $first = $chambers->first();

        return new self(
            id: $doctor->id,
            slug: $doctor->slug,
            name: $doctor->localizedName(),
            initials: strtoupper(mb_substr($doctor->first_name, 0, 1).mb_substr($doctor->last_name, 0, 1)),
            specialties: $doctor->specialties->map(SpecialtyData::fromModel(...))->all(),
            degrees: $doctor->degrees,
            headline: $doctor->localizedHeadline(),
            photo_url: $doctor->profile_photo_url,
            rating: $doctor->rating,
            reviews_count: $doctor->reviews_count,
            years_of_experience: $doctor->years_of_experience,
            currency: $doctor->currency,
            min_fee: $doctor->min_fee,
            areas: $chambers->pluck('area')->filter()->unique('id')->map(AreaData::fromModel(...))->values()->all(),
            city: $first?->area?->city?->localizedName(),
            visits: collect($first === null ? [] : $first->schedule)
                ->where('is_open', true)
                ->map(fn (array $day): array => ['day' => $day['day'], 'opens_at' => $day['opens_at'], 'closes_at' => $day['closes_at']])
                ->values()->all(),
            social: $doctor->social,
            distance_km: isset($doctor->distance_km) ? round((float) $doctor->distance_km, 1) : null,
            url: locale_route('doctors.show', ['doctor' => $doctor->slug]),
            accepts_appointments: (bool) ($doctor->accepts_appointments ?? true),
            is_claimed: ! $doctor->isUnclaimed(),
            call_phone: $doctor->isUnclaimed() ? $chambers->pluck('phone')->filter()->first() : null,
        );
    }

    public function specialtyNames(): string
    {
        return implode(', ', array_column($this->specialties, 'name'));
    }
}
