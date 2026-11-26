<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Database\Seeders;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Seeder;

final class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (OrganizationType::cases() as $type) {
            $owner = User::factory()->role(UserRole::Organization)->create([
                'name' => "{$type->label()} Owner",
                'email' => "org-{$type->value}@docora.test",
            ]);

            Organization::factory()->type($type)->withOwner($owner)->create(['name' => "Demo {$type->label()}"]);
        }
    }
}
