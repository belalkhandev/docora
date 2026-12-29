<?php

namespace App\Modules\Doctors\Database\Factories;

use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Enums\DoctorType;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Doctor> */
final class DoctorFactory extends Factory
{
    protected $model = Doctor::class;

    public function definition(): array
    {
        $first = fake()->firstName();
        $last = fake()->lastName();

        return [
            'slug' => Str::slug("dr {$first} {$last}").'-'.fake()->unique()->numerify('###'),
            'title' => 'Dr.',
            'first_name' => $first,
            'last_name' => $last,
            'degrees' => 'MBBS, FCPS',
            'headline' => fake()->sentence(8),
            'bio' => fake()->paragraph(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('01#########'),
            'registration_number' => 'A-'.fake()->unique()->numerify('#####'),
            'type' => DoctorType::Medical,
            'years_of_experience' => fake()->numberBetween(2, 30),
            'currency' => 'BDT',
            'languages' => ['Bangla', 'English'],
            'services' => ['Consultation'],
            'education' => [],
            'experience' => [],
            'social' => ['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''],
            'rating' => 4.5,
            'reviews_count' => 10,
            'min_fee' => 800,
            'status' => DoctorStatus::Published,
            'accepts_appointments' => true,
            'published_at' => now(),
            'profile_paid_at' => now(),
            'appointments_until' => now()->addYear(),
            'prescriptions_until' => now()->addYear(),
            'search_text' => '',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Doctor $doctor): void {
            if ($doctor->specialties()->exists()) {
                return;
            }

            $id = Specialty::query()->inRandomOrder()->value('id');

            if ($id !== null) {
                $doctor->syncSpecialties([$id]);
            }
        });
    }

    public function withSpecialties(string ...$slugs): static
    {
        return $this->afterCreating(function (Doctor $doctor) use ($slugs): void {
            $doctor->syncSpecialties(Specialty::idsFor($slugs));
        });
    }

    public function unpaid(): static
    {
        return $this->state(['profile_paid_at' => null, 'appointments_until' => null, 'prescriptions_until' => null, 'status' => DoctorStatus::Pending, 'accepts_appointments' => false]);
    }

    public function unclaimed(): static
    {
        return $this->state([
            'user_id' => null, 'email' => null, 'phone' => null, 'bio' => null, 'languages' => [], 'services' => [], 'years_of_experience' => 0,
            'rating' => 0, 'reviews_count' => 0, 'min_fee' => null, 'accepts_appointments' => false,
            'profile_paid_at' => null, 'appointments_until' => null, 'prescriptions_until' => null, 'imported_at' => now(), 'claimed_at' => null,
        ]);
    }

    public function dental(): static
    {
        return $this->state(['type' => DoctorType::Dental]);
    }

    public function status(DoctorStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
