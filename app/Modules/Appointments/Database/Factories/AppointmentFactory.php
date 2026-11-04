<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Database\Factories;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

final class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        return [
            'reference' => 'APT-'.Str::upper(Str::random(8)),
            'chamber_id' => Chamber::factory(),
            'doctor_id' => fn (array $attributes) => Chamber::query()->whereKey($attributes['chamber_id'])->value('doctor_id'),
            'patient_name' => fake()->name(),
            'patient_phone' => fake()->unique()->numerify('01#########'),
            'patient_age' => fake()->numberBetween(1, 80),
            'patient_gender' => fake()->randomElement(['male', 'female']),
            'reason' => fake()->sentence(),
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Pending,
            'source' => 'web',
        ];
    }

    public function status(AppointmentStatus $status, ?int $serial = null): static
    {
        return $this->state(['status' => $status, 'serial' => $serial, 'expected_time' => $serial ? '17:00:00' : null]);
    }
}
