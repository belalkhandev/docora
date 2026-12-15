<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Database\Factories;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Organization> */
final class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        $name = fake()->company().' '.fake()->randomElement(['Hospital', 'Clinic', 'Medical Centre']);

        return [
            'type' => OrganizationType::Hospital,
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'status' => OrganizationStatus::Active,
            'phone' => fake()->numerify('01#########'),
            'email' => fake()->unique()->companyEmail(),
            'address' => fake()->address(),
            'verified_at' => now(),
        ];
    }

    public function type(OrganizationType $type): static
    {
        return $this->state(['type' => $type]);
    }

    public function pending(): static
    {
        return $this->state(['status' => OrganizationStatus::Pending, 'verified_at' => null]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => OrganizationStatus::Suspended]);
    }

    public function withOwner(?User $user = null): static
    {
        return $this->afterCreating(function (Organization $organization) use ($user): void {
            $owner = $user ?? User::factory()->role(UserRole::Organization)->create();
            $organization->members()->create(['user_id' => $owner->id, 'role' => OrgRole::Owner]);
        });
    }
}
