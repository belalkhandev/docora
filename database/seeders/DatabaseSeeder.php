<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Appointments\Database\Seeders\AppointmentDemoSeeder;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Blogs\Database\Seeders\BlogSeeder;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Database\Seeders\DoctorSeeder;
use App\Modules\Hospitals\Database\Seeders\HospitalSeeder;
use App\Modules\Organizations\Database\Seeders\OrganizationSeeder;
use App\Modules\Prescriptions\Database\Seeders\DrugSeeder;
use App\Modules\Reviews\Database\Seeders\ReviewSeeder;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->role(UserRole::Admin)->create([
            'name' => 'Admin',
            'email' => 'admin@docora.test',
        ]);

        $this->call([CatalogSeeder::class, HospitalSeeder::class, DoctorSeeder::class, DrugSeeder::class, AppointmentDemoSeeder::class, ReviewSeeder::class, BlogSeeder::class, OrganizationSeeder::class]);
    }
}
