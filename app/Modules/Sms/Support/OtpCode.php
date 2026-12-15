<?php

declare(strict_types=1);

namespace App\Modules\Sms\Support;

final class OtpCode
{
    private const string FIXED_CODE = '123456';

    public static function generate(): string
    {
        return app()->environment(['local', 'testing'])
            ? self::FIXED_CODE
            : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
