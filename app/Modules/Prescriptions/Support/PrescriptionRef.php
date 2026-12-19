<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

use Illuminate\Support\Facades\DB;

final class PrescriptionRef
{
    private const string ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const int LENGTH = 8;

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
