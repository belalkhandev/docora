<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Services;

use App\Modules\Chambers\Models\Chamber;
use Carbon\CarbonImmutable;

final class BookingCalendar
{
    public const int MAX_ADVANCE_DAYS = 10;

    public function bookableDates(Chamber $chamber, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $horizon = min($chamber->advance_days, self::MAX_ADVANCE_DAYS);
        $dates = [];

        for ($offset = 0; $offset <= $horizon; $offset++) {
            $date = $now->addDays($offset);
            $day = $chamber->openDay(strtolower($date->englishDayOfWeek));

            if ($day === null || ($offset === 0 && $now->format('H:i') >= $day['closes_at'])) {
                continue;
            }

            $dates[] = $date->toDateString();
        }

        return $dates;
    }

    public function expectedTime(Chamber $chamber, string $date, int $serial): ?string
    {
        $day = $chamber->openDay(strtolower(CarbonImmutable::parse($date)->englishDayOfWeek));

        if ($day === null) {
            return null;
        }

        $opens = $this->minutes($day['opens_at']);
        $latest = max($opens, $this->minutes($day['closes_at']) - $chamber->slot_minutes);
        $minutes = min($opens + ($serial - 1) * $chamber->slot_minutes, $latest);

        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }

    private function minutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }
}
