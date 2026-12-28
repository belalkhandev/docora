<?php

namespace App\Modules\Organizations\Data;

use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class OrganizationInputData extends Data
{
    public function __construct(
        public string $type,
        public string $name,
        public string $phone,
        public string $owner_name,
        public string $owner_email,
        public string $owner_phone,
        public ?string $name_bn = null,
        public ?string $email = null,
        public ?string $address = null,
        public ?string $trade_license_no = null,
        public ?string $dgda_license_no = null,
        public bool $verified = false,
    ) {}

    /** The phone is how they set their password, so it is kept in the one form SMS can reach. */
    public static function prepareForPipeline(array $properties): array
    {
        if (is_string($properties['owner_phone'] ?? null)) {
            $properties['owner_phone'] = SmsNumbers::normalize($properties['owner_phone']) ?? $properties['owner_phone'];
        }

        return $properties;
    }

    public static function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(OrganizationType::class)],
            'name' => ['required', 'string', 'max:150'],
            'name_bn' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'trade_license_no' => ['nullable', 'string', 'max:60'],
            'dgda_license_no' => ['nullable', 'string', 'max:60'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'verified' => ['nullable', 'boolean'],
        ];
    }
}
