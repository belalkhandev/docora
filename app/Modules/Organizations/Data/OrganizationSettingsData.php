<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Data;

use Spatie\LaravelData\Data;

final class OrganizationSettingsData extends Data
{
    public function __construct(
        public string $name,
        public string $phone,
        public ?string $name_bn = null,
        public ?string $email = null,
        public ?string $address = null,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'name_bn' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }
}
