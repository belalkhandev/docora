<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Database\Seeders;

use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use App\Modules\Hospitals\Models\Hospital;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class HospitalSeeder extends Seeder
{
    public function run(): void
    {
        $cities = City::query()->pluck('id', 'name');

        foreach ($this->mock()['hospitals'] as $row) {
            $cityId = $cities[$row['city']];
            $areaId = Area::query()->where('city_id', $cityId)->where('slug', Str::slug($row['area']))->value('id');

            Hospital::query()->updateOrCreate(['slug' => $row['slug']], [
                'city_id' => $cityId,
                'area_id' => $areaId,
                'name' => $row['name'],
                'name_bn' => $row['nameBn'],
                'ownership' => $row['ownership'],
                'featured' => $row['featured'],
                'address' => $row['address'],
                'phone' => $row['phone'],
                'emergency_phone' => $row['emergencyPhone'] ?? null,
                'website' => $row['website'] ?? null,
                'established' => $row['established'],
                'beds' => $row['beds'],
                'about' => $row['about'],
                'about_bn' => $row['aboutBn'],
                'departments' => $row['departments'],
            ]);
        }
    }

    private function mock(): array
    {
        return json_decode(file_get_contents(database_path('seeders/data/mock.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
