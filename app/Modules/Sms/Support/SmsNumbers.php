<?php

declare(strict_types=1);

namespace App\Modules\Sms\Support;

final class SmsNumbers
{
    public static function normalize(string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if (strlen($digits) === 13 && str_starts_with($digits, '880')) {
            $digits = '0'.substr($digits, 3);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $digits = '0'.$digits;
        }

        return preg_match('/^01[3-9]\d{8}$/', $digits) === 1 ? $digits : null;
    }

    /**
     * @param  list<string>  $inputs
     * @return array{valid: list<string>, invalid: list<string>, duplicates: int}
     */
    public static function parse(array $inputs): array
    {
        $valid = [];
        $invalid = [];
        $duplicates = 0;

        foreach ($inputs as $input) {
            $input = trim($input);

            if ($input === '') {
                continue;
            }

            $number = self::normalize($input);

            if ($number === null) {
                $invalid[] = $input;
            } elseif (isset($valid[$number])) {
                $duplicates++;
            } else {
                $valid[$number] = true;
            }
        }

        return ['valid' => array_map(strval(...), array_keys($valid)), 'invalid' => $invalid, 'duplicates' => $duplicates];
    }
}
