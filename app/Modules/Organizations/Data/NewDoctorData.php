<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Data;

use App\Modules\Doctors\Data\RegisterDoctorData;
use App\Modules\Doctors\Enums\DoctorType;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class NewDoctorData extends Data
{
    public function __construct(
        public string $title,
        public string $full_name,
        public string $email,
        public string $phone,
        public string $gender,
        public string $doctor_type,
        public string $registration_number,
        /** @var list<string> */
        public array $specialties = [],
        public ?string $degrees = null,
    ) {}

    public static function rules(): array
    {
        return [
            'title' => ['required', Rule::in(RegisterDoctorData::TITLES)],
            'full_name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'gender' => ['required', 'in:'.implode(',', RegisterDoctorData::GENDERS)],
            'doctor_type' => ['required', Rule::enum(DoctorType::class)],
            'registration_number' => ['required', 'string', 'max:40'],
            'specialties' => ['array', 'max:5'],
            'specialties.*' => ['string', 'distinct', 'exists:specialties,slug'],
            'degrees' => ['nullable', 'string', 'max:255'],
        ];
    }
}
