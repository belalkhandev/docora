<?php

declare(strict_types=1);

namespace App\Modules\Chambers\Models;

use App\Modules\Catalog\Models\Area;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Hospitals\Models\Hospital;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chamber extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'schedule' => 'array',
        'auto_confirm' => 'boolean',
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected static function newFactory(): ChamberFactory
    {
        return ChamberFactory::new();
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function openDay(string $weekday): ?array
    {
        foreach ($this->schedule as $day) {
            if ($day['day'] === $weekday && $day['is_open']) {
                return $day;
            }
        }

        return null;
    }

    public function sessionsFor(string $weekday): array
    {
        $day = $this->openDay($weekday);

        return $day === null ? [] : self::daySessions($day, (int) $this->daily_limit);
    }

    public function scheduleWithSessions(): array
    {
        return array_map(
            fn (array $day): array => [...$day, 'sessions' => self::daySessions($day, (int) $this->daily_limit)],
            $this->schedule ?? [],
        );
    }

    public static function daySessions(array $day, int $fallbackLimit = 0): array
    {
        $sessions = $day['sessions'] ?? [];

        if ($sessions === []) {
            return [['opens_at' => $day['opens_at'], 'closes_at' => $day['closes_at'], 'limit' => $fallbackLimit]];
        }

        return array_values(array_map(
            fn (array $session): array => [
                'opens_at' => $session['opens_at'],
                'closes_at' => $session['closes_at'],
                'limit' => (int) ($session['limit'] ?? 0),
            ],
            $sessions,
        ));
    }
}
