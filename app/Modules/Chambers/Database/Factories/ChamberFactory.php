<?php

declare(strict_types=1);

namespace App\Modules\Chambers\Database\Factories;

use App\Modules\Catalog\Models\Area;
use App\Modules\Chambers\Enums\Weekday;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

final class ChamberFactory extends Factory
{
    protected $model = Chamber::class;

    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            'area_id' => Area::query()->inRandomOrder()->value('id') ?? 1,
            'name' => fake()->company().' Clinic',
            'address' => fake()->streetAddress(),
            'phone' => fake()->numerify('01#########'),
            'fee' => fake()->randomElement([500, 800, 1000, 1200]),
            'slot_minutes' => 15,
            'daily_limit' => 40,
            'advance_days' => 10,
            'auto_confirm' => false,
            'is_active' => true,
            'schedule' => self::schedule(),
            'position' => 0,
        ];
    }

    public static function schedule(array $closed = ['friday'], string $opens = '17:00', string $closes = '21:00', ?int $limit = null): array
    {
        return array_map(
            fn (Weekday $day): array => [
                'day' => $day->value,
                'is_open' => ! in_array($day->value, $closed, true),
                'opens_at' => $opens,
                'closes_at' => $closes,
                ...($limit === null ? [] : ['sessions' => [['opens_at' => $opens, 'closes_at' => $closes, 'limit' => $limit]]]),
            ],
            Weekday::cases(),
        );
    }
}
