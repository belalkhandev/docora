<?php

declare(strict_types=1);

namespace App\Modules\Auth\Data;

use Spatie\LaravelData\Data;

final class TokenData extends Data
{
    public function __construct(
        public string $token,
        public AuthUserData $user,
        public string $token_type = 'Bearer',
    ) {}
}
