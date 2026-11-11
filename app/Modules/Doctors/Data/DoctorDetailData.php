<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Data;

use App\Modules\Catalog\Data\SpecialtyData;
use App\Modules\Chambers\Data\ChamberData;
use App\Modules\Doctors\Models\Doctor;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

final class DoctorDetailData extends Data
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $initials,
        public SpecialtyData $specialty,
        public string $degrees,
        public ?string $headline,
        public ?string $bio,
        public ?string $photo_url,
        public float $rating,
        public int $reviews_count,
        public int $years_of_experience,
        public string $currency,
        public ?int $min_fee,
        public ?string $registration_number,
        public array $languages,
        public array $services,
        public array $education,
        public array $experience,
        public array $faqs,
        public array $social,
        #[DataCollectionOf(ChamberData::class)]
        public array $chambers,
        public string $url,
        public bool $accepts_appointments = true,
    ) {}

    public static function fromModel(Doctor $doctor): self
    {
        $chambers = $doctor->activeChambers;

        return new self(
            id: $doctor->id,
            slug: $doctor->slug,
            name: $doctor->localizedName(),
            initials: strtoupper(mb_substr($doctor->first_name, 0, 1).mb_substr($doctor->last_name, 0, 1)),
            specialty: SpecialtyData::fromModel($doctor->specialty),
            degrees: $doctor->degrees,
            headline: $doctor->localizedHeadline(),
            bio: $doctor->localizedBio(),
            photo_url: $doctor->profile_photo_url,
            rating: $doctor->rating,
            reviews_count: $doctor->reviews_count,
            years_of_experience: $doctor->years_of_experience,
            currency: $doctor->currency,
            min_fee: $chambers->min('fee'),
            registration_number: $doctor->registration_number,
            languages: $doctor->languages,
            services: $doctor->localizedServices(),
            education: $doctor->education,
            experience: $doctor->experience,
            faqs: $doctor->localizedFaqs(),
            social: array_filter($doctor->social),
            chambers: $chambers->map(ChamberData::fromModel(...))->all(),
            url: locale_route('doctors.show', ['doctor' => $doctor->slug]),
            accepts_appointments: (bool) ($doctor->accepts_appointments ?? true),
        );
    }
}
