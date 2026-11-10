<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Services;

use App\Modules\Chambers\Models\Chamber;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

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

    public function sessions(Chamber $chamber, string $date): array
    {
        return $chamber->sessionsFor(strtolower(CarbonImmutable::parse($date)->englishDayOfWeek));
    }

    public function sessionIsOver(array $session, string $date, ?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now();

        return $date === $now->toDateString() && $now->format('H:i') >= $session['closes_at'];
    }

    public function resolveSession(Chamber $chamber, string $date, ?int $requested, ?CarbonImmutable $now = null): int
    {
        $sessions = $this->sessions($chamber, $date);

        if ($sessions === []) {
            return 0;
        }

        if ($requested !== null) {
            if (! isset($sessions[$requested])) {
                throw ValidationException::withMessages(['session' => __('appointments::messages.session_unavailable')]);
            }

            return $requested;
        }

        foreach ($sessions as $index => $session) {
            if (! $this->sessionIsOver($session, $date, $now)) {
                return $index;
            }
        }

        return count($sessions) - 1;
    }

    public function expectedTime(Chamber $chamber, string $date, int $position, int $session = 0): ?string
    {
        $sessions = $this->sessions($chamber, $date);
        $window = $sessions[$session] ?? $sessions[0] ?? null;

        if ($window === null) {
            return null;
        }

        $opens = $this->minutes($window['opens_at']);
        $latest = max($opens, $this->minutes($window['closes_at']) - $chamber->slot_minutes);
        $minutes = min($opens + ($position - 1) * $chamber->slot_minutes, $latest);

        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }

    private function minutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }
}
