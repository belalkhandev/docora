<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Data;

use App\Support\RichText;
use Spatie\LaravelData\Data;

final class HospitalInputData extends Data
{
    public function __construct(
        public string $name,
        public string $ownership,
        public string $area,
        public string $address,
        public string $phone,
        public string $about,
        public string $departments,
        public bool $featured = false,
        public ?string $city = null,
        public ?string $name_bn = null,
        public ?string $emergency_phone = null,
        public ?string $website = null,
        public ?int $established = null,
        public ?int $beds = null,
        public ?string $about_bn = null,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'name_bn' => ['nullable', 'string', 'max:150'],
            'ownership' => ['required', 'in:Government,Private'],
            'city' => ['nullable', 'exists:cities,slug'],
            'area' => ['required', 'exists:areas,slug'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'established' => ['nullable', 'integer', 'between:1800,2100'],
            'beds' => ['nullable', 'integer', 'between:0,20000'],
            'about' => ['required', 'string', 'max:20000', RichText::max(2000)],
            'about_bn' => ['nullable', 'string', 'max:20000', RichText::max(2000)],
            'departments' => ['required', 'string', 'max:1000'],
            'featured' => ['nullable', 'boolean'],
        ];
    }

    public function departmentList(): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\n,]+/', $this->departments) ?: []))));
    }
}
