<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

use Carbon\CarbonImmutable;
use Throwable;

final class FollowUpDate
{
    public static function resolve(mixed $content, ?string $visitDate): ?string
    {
        $followUp = is_array($content) ? ($content['followUp'] ?? null) : null;

        if (! is_array($followUp)) {
            return null;
        }

        try {
            return match ($followUp['mode'] ?? 'none') {
                'date' => empty($followUp['date']) ? null : CarbonImmutable::createFromFormat('!Y-m-d', (string) $followUp['date'])->toDateString(),
                'after' => self::after($followUp, $visitDate),
                default => null,
            };
        } catch (Throwable) {
            return null;
        }
    }

    private static function after(array $followUp, ?string $visitDate): ?string
    {
        $value = (int) ($followUp['value'] ?? 0);

        if ($value < 1 || $value > 730 || $visitDate === null) {
            return null;
        }

        $start = CarbonImmutable::parse($visitDate);

        $date = match ($followUp['unit'] ?? 'day') {
            'week' => $start->addWeeks($value),
            'month' => $start->addMonthsNoOverflow($value),
            default => $start->addDays($value),
        };

        return $date->toDateString();
    }
}
