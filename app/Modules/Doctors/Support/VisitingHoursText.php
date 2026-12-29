<?php

namespace App\Modules\Doctors\Support;

use App\Modules\Chambers\Enums\Weekday;

final class VisitingHoursText
{
    private const string TIMES = '/(\d{1,2})(?:[:.](\d{2}))?\s*([ap])\.?m\.?\s*(?:to|-|–|—)\s*(\d{1,2})(?:[:.](\d{2}))?\s*([ap])\.?m\.?/iu';

    /**
     * Reads texts like "5pm to 9pm (Closed: Friday)" or "Sat to Thu, 5:30 PM - 8 PM". Gives null when anything in the
     * text is unclear, because a wrong visiting time is worse than none.
     *
     * @return list<array{day: string, is_open: bool, opens_at: string, closes_at: string}>|null
     */
    public static function schedule(string $text): ?array
    {
        if (preg_match_all(self::TIMES, $text, $found, PREG_SET_ORDER) !== 1) {
            return null;
        }

        $opens = self::time($found[0][1], $found[0][2], $found[0][3]);
        $closes = self::time($found[0][4], $found[0][5], $found[0][6]);
        $days = self::openDays((string) preg_replace(self::TIMES, ' ', $text));

        if ($opens === null || $closes === null || $opens >= $closes || $days === []) {
            return null;
        }

        return self::week($days, $opens, $closes);
    }

    /**
     * @param  list<string>  $days
     * @return list<array{day: string, is_open: bool, opens_at: string, closes_at: string}>
     */
    public static function week(array $days, string $opens = '17:00', string $closes = '21:00'): array
    {
        return array_map(fn (Weekday $day): array => [
            'day' => $day->value,
            'is_open' => in_array($day->value, $days, true),
            'opens_at' => $opens,
            'closes_at' => $closes,
        ], Weekday::cases());
    }

    /** @return list<string> */
    private static function openDays(string $text): array
    {
        $all = array_column(Weekday::cases(), 'value');
        $words = trim((string) preg_replace('/[\s,;:.()&]+|\band\b/u', ' ', mb_strtolower($text)));
        $words = trim((string) preg_replace('/\s+/', ' ', $words));

        if (in_array($words, ['every day', 'everyday', 'daily'], true)) {
            return $all;
        }

        $closed = preg_match('/^(?:every ?day |daily )?(?:closed|off)(?: on)? (.+)$/', $words, $match) === 1;
        $named = self::named($closed ? $match[1] : $words, $all);

        return $closed && $named !== [] ? array_values(array_diff($all, $named)) : $named;
    }

    /**
     * @param  list<string>  $all
     * @return list<string>
     */
    private static function named(string $words, array $all): array
    {
        $words = (string) preg_replace('/\s*(?:\bto\b|-|–|—)\s*/u', '~', $words);
        $days = [];

        foreach (explode(' ', $words) as $part) {
            $ends = array_map(self::day(...), explode('~', $part));

            if (in_array(null, $ends, true) || count($ends) > 2) {
                return [];
            }

            $from = (int) array_search($ends[0], $all, true);
            $until = (int) array_search($ends[1] ?? $ends[0], $all, true);

            for ($step = 0; $step <= ($until - $from + 7) % 7; $step++) {
                $days[] = $all[($from + $step) % 7];
            }
        }

        return array_values(array_unique($days));
    }

    private static function day(string $word): ?string
    {
        foreach (Weekday::cases() as $day) {
            if (strlen($word) >= 3 && str_starts_with($day->value, $word)) {
                return $day->value;
            }
        }

        return null;
    }

    private static function time(string $hour, string $minute, string $half): ?string
    {
        $hour = (int) $hour;
        $minute = (int) $minute;

        if ($hour < 1 || $hour > 12 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour % 12 + (strtolower($half) === 'p' ? 12 : 0), $minute);
    }
}
