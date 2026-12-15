<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

use App\Modules\Prescriptions\Models\Drug;

final class DrugKey
{
    private const int MAX_LENGTH = 450;

    private const array FORM_ALIASES = ['tab' => 'tablet', 'cap' => 'capsule', 'syp' => 'syrup', 'inj' => 'injection', 'inh' => 'inhaler'];

    private const array FORM_RELEASES = [
        'extended release' => 'er', 'extend release' => 'er', 'sustained release' => 'sr', 'controlled release' => 'cr',
        'modified release' => 'mr', 'delayed release' => 'dr', 'prolonged release' => 'pr', 'timed release' => 'tr',
        'long acting' => 'la', 'retard' => 'retard', 'mups' => 'mups',
    ];

    private const array BRAND_RELEASES = [
        'xr' => 'er', 'er' => 'er', 'xl' => 'er', 'extend' => 'er', 'extended' => 'er', 'sr' => 'sr', 'cr' => 'cr', 'mr' => 'mr',
        'dr' => 'dr', 'pr' => 'pr', 'la' => 'la', 'retard' => 'retard', 'mups' => 'mups', 'cd' => 'cd', 'od' => 'od',
    ];

    public static function for(Drug $drug): string
    {
        $generic = self::squish((string) $drug->generic);
        $strength = str_replace(' ', '', self::squish((string) $drug->strength));

        if ($generic === '' || $strength === '') {
            return self::forName((string) $drug->display_name);
        }

        [$form, $releases] = self::form((string) $drug->form);
        $releases = array_values(array_unique([...$releases, ...self::brandReleases((string) $drug->brand)]));
        sort($releases);

        return mb_substr(implode('|', ['generic', $generic, $form, $strength, implode('+', $releases)]), 0, self::MAX_LENGTH);
    }

    public static function forName(string $name): string
    {
        return mb_substr('name|'.self::squish($name), 0, self::MAX_LENGTH);
    }

    public static function isComparable(string $key): bool
    {
        return str_starts_with($key, 'generic|');
    }

    private static function form(string $raw): array
    {
        $form = self::squish($raw);
        $releases = [];

        foreach (self::FORM_RELEASES as $phrase => $code) {
            $pattern = '/\(\s*'.$phrase.'\s*\)|\b'.$phrase.'\b/u';

            if (preg_match($pattern, $form) === 1) {
                $releases[] = $code;
                $form = self::squish((string) preg_replace($pattern, ' ', $form));
            }
        }

        $bare = rtrim($form, '.');

        return [self::FORM_ALIASES[$bare] ?? $bare, $releases];
    }

    private static function brandReleases(string $brand): array
    {
        $tokens = preg_split('/[\s\-()]+/u', self::squish($brand), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(array_map(
            fn (string $token): ?string => self::BRAND_RELEASES[$token] ?? null,
            array_slice($tokens, 1),
        )));
    }

    private static function squish(string $value): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)));
    }
}
