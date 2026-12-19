<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Data;

use App\Modules\Hospitals\Models\Hospital;
use App\Support\RichText;
use Spatie\LaravelData\Data;

final class HospitalData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
        public string $ownership,
        public bool $featured,
        public string $address,
        public string $area,
        public string $city,
        public string $phone,
        public ?string $emergency_phone,
        public ?string $website,
        public ?int $established,
        public ?int $beds,
        public string $about,
        public array $departments,
        public int $doctors_count,
        public string $url,
        public ?string $about_html = null,
    ) {}

    public static function fromModel(Hospital $hospital): self
    {
        return new self(
            slug: $hospital->slug,
            name: $hospital->localizedName(),
            ownership: $hospital->ownership,
            featured: $hospital->featured,
            address: $hospital->address,
            area: $hospital->area->localizedName(),
            city: $hospital->city->localizedName(),
            phone: $hospital->phone,
            emergency_phone: $hospital->emergency_phone,
            website: $hospital->website,
            established: $hospital->established,
            beds: $hospital->beds,
            about: (string) RichText::plain($hospital->localizedAbout()),
            departments: $hospital->departments,
            doctors_count: (int) ($hospital->doctors_count ?? 0),
            url: locale_route('hospitals.show', ['hospital' => $hospital->slug]),
        );
    }
}
