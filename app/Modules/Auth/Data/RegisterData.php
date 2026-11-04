<?php

declare(strict_types=1);

namespace App\Modules\Auth\Data;

use Spatie\LaravelData\Attributes\Validation\Confirmed;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Unique;
use Spatie\LaravelData\Data;

final class RegisterData extends Data
{
    public function __construct(
        #[Required, Max(120)]
        public string $name,
        #[Required, Email, Max(255), Unique('users', 'email')]
        public string $email,
        #[Required, Regex('/^\+?[0-9]{10,15}$/'), Unique('users', 'phone')]
        public string $phone,
        #[Required, Min(8), Max(255), Confirmed]
        public string $password,
        #[Max(100)]
        public ?string $device_name = null,
    ) {}
}
