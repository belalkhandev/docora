<?php

namespace App\Modules\Prescriptions\Support;

use Illuminate\Support\Facades\DB;

final class PrescriptionRef
{
    private const string ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const int LENGTH = 8;

    public const string PATTERN = '/^['.self::ALPHABET.']{'.self::LENGTH.'}$/';

    /** The ref a device printed already, unless another prescription has it. */
    public static function keepOrUnused(?string $ref): string
    {
        return $ref === null || DB::table('prescriptions')->where('ref', $ref)->exists() ? self::unused() : $ref;
    }

    public static function unused(): string
    {
        do {
            $ref = '';

            for ($index = 0; $index < self::LENGTH; $index++) {
                $ref .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (DB::table('prescriptions')->where('ref', $ref)->exists());

        return $ref;
    }
}
