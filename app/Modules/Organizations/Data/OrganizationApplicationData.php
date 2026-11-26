<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Data;

use App\Modules\Organizations\Enums\OrganizationType;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class OrganizationApplicationData extends Data
{
    public function __construct(
        public string $type,
        public string $name,
        public string $phone,
        public string $address,
        public string $trade_license_no,
        public string $owner_name,
        public string $owner_email,
        public string $owner_phone,
        public string $password,
        public ?string $email = null,
        public ?string $dgda_license_no = null,
    ) {}

    public static function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(OrganizationType::class)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'trade_license_no' => ['required', 'string', 'max:60'],
            'dgda_license_no' => ['nullable', 'required_if:type,pharma', 'string', 'max:60'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_phone' => ['required', 'regex:/^\+?[0-9]{10,15}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ];
    }
}
