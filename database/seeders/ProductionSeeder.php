<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Prescriptions\Database\Seeders\DrugSeeder;
use Illuminate\Database\Seeder;

final class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CatalogSeeder::class, DrugSeeder::class]);

        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if ($email && $password) {
            User::query()->updateOrCreate(['email' => $email], [
                'name' => env('ADMIN_NAME', 'Administrator'),
                'password' => $password,
                'role' => UserRole::Admin,
                'is_active' => true,
            ]);
        }
    }
}
