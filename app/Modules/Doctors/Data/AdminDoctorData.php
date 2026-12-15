<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Data;

use App\Modules\Doctors\Enums\DoctorType;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class AdminDoctorData extends Data
{
    public function __construct(
        public string $title,
        public string $first_name,
        public string $last_name,
        public string $specialty,
        public string $degrees,
        public int $years_of_experience,
        public string $status,
        public string $type,
        public ?string $headline = null,
        public ?string $bio = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $registration_number = null,
    ) {}

    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:20'],
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'specialty' => ['required', 'exists:specialties,slug'],
            'degrees' => ['required', 'string', 'max:255'],
            'years_of_experience' => ['required', 'integer', 'between:0,70'],
            'status' => ['required', 'in:published,pending,draft,suspended'],
            'type' => ['required', Rule::enum(DoctorType::class)],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'registration_number' => ['nullable', 'string', 'max:40'],
        ];
    }
}
