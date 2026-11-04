<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Data;

use Spatie\LaravelData\Data;

final class RegisterDoctorData extends Data
{
    public function __construct(
        public string $first_name,
        public string $last_name,
        public string $email,
        public string $phone,
        public string $specialty,
        public string $registration_number,
        public string $password,
        public ?string $device_name = null,
    ) {}

    public static function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'regex:/^\+?[0-9\s\-]{10,18}$/', 'unique:users,phone'],
            'specialty' => ['required', 'string', 'exists:specialties,slug'],
            'registration_number' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
