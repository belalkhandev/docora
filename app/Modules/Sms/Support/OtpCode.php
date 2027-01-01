<?php

namespace App\Modules\Sms\Support;

final class OtpCode
{
    public const int LENGTH = 4;

    private const string FIXED_CODE = '1234';

    public static function generate(): string
    {
        return app()->environment(['local', 'testing'])
            ? self::FIXED_CODE
            : str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);
    }
}
