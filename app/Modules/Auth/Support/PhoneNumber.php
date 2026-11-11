<?php

declare(strict_types=1);

namespace App\Modules\Auth\Support;

final class PhoneNumber
{
    /**
     * @return list<string>
     */
    public static function variants(string $input): array
    {
        $trimmed = trim($input);
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        $national = str_starts_with($digits, '880') && strlen($digits) === 13 ? '0'.substr($digits, 3) : $digits;

        $values = [$trimmed, $digits, $national];

        if (preg_match('/^01\d{9}$/', $national) === 1) {
            array_push($values, '88'.$national, '+88'.$national);
        } elseif ($digits !== '') {
            $values[] = '+'.$digits;
        }

        return array_values(array_unique(array_filter($values, fn (string $value): bool => $value !== '')));
    }
}
