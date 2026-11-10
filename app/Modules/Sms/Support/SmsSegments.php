<?php

declare(strict_types=1);

namespace App\Modules\Sms\Support;

final class SmsSegments
{
    private const string GSM = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    private const string GSM_EXTENDED = "^{}\\[~]|€\f";

    public static function unicode(string $body): bool
    {
        foreach (mb_str_split($body) as $char) {
            if (! str_contains(self::GSM, $char) && ! str_contains(self::GSM_EXTENDED, $char)) {
                return true;
            }
        }

        return false;
    }

    public static function length(string $body): int
    {
        if (self::unicode($body)) {
            return (int) (strlen(mb_convert_encoding($body, 'UTF-16BE', 'UTF-8')) / 2);
        }

        $length = 0;

        foreach (mb_str_split($body) as $char) {
            $length += str_contains(self::GSM_EXTENDED, $char) ? 2 : 1;
        }

        return $length;
    }

    public static function count(string $body): int
    {
        $length = self::length($body);
        [$single, $part] = self::unicode($body) ? [70, 67] : [160, 153];

        return $length <= $single ? 1 : (int) ceil($length / $part);
    }
}
