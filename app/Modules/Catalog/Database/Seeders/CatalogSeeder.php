<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use App\Modules\Catalog\Models\Specialty;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class CatalogSeeder extends Seeder
{
    private const array CITIES = [
        'Dhaka' => 'ঢাকা',
        'Chattogram' => 'চট্টগ্রাম',
        'Sylhet' => 'সিলেট',
    ];

    private const array SPECIALTIES = [
        'Cardiology' => 'হৃদরোগ',
        'Dermatology' => 'চর্মরোগ',
        'Pediatrics' => 'শিশুরোগ',
        'Orthopedics' => 'অর্থোপেডিক্স',
        'Neurology' => 'স্নায়ুরোগ',
        'Gynecology' => 'স্ত্রীরোগ',
        'Medicine' => 'মেডিসিন',
        'ENT' => 'নাক-কান-গলা',
        'Endocrinology' => 'ডায়াবেটিস ও হরমোন',
        'Gastroenterology' => 'পরিপাকতন্ত্র ও লিভার',
        'Ophthalmology' => 'চক্ষুরোগ',
        'Psychiatry' => 'মানসিক রোগ',
        'Urology' => 'ইউরোলজি (মূত্রতন্ত্র)',
        'Surgery' => 'সার্জারি',
        'Pulmonology' => 'বক্ষব্যাধি ও ফুসফুস',
        'Nephrology' => 'কিডনি রোগ',
        'Oncology' => 'ক্যান্সার',
        'Dentistry' => 'দন্তচিকিৎসা',
        'Physiotherapy' => 'ফিজিওথেরাপি',
        'Hematology' => 'রক্তরোগ',
        'Rheumatology' => 'বাত ও আর্থ্রাইটিস',
    ];

    private const array AREAS = [
        'Dhaka' => [
            'Dhanmondi' => ['ধানমন্ডি', 23.7461, 90.3742],
            'Gulshan' => ['গুলশান', 23.7925, 90.4078],
            'Uttara' => ['উত্তরা', 23.8759, 90.3795],
            'Mirpur' => ['মিরপুর', 23.8069, 90.3687],
            'Banani' => ['বনানী', 23.7937, 90.4066],
            'Mohammadpur' => ['মোহাম্মদপুর', 23.7662, 90.3589],
            'Bashundhara' => ['বসুন্ধরা', 23.8193, 90.4526],
            'Motijheel' => ['মতিঝিল', 23.733, 90.4172],
            'Shyamoli' => ['শ্যামলী', 23.7742, 90.3654],
            'Khilgaon' => ['খিলগাঁও', 23.7507, 90.4286],
            'Wari' => ['ওয়ারী', 23.7186, 90.4166],
            'Panthapath' => ['পান্থপথ', 23.7516, 90.3877],
            'Shahbagh' => ['শাহবাগ', 23.7385, 90.3955],
            'Agargaon' => ['আগারগাঁও', 23.7778, 90.3799],
        ],
        'Chattogram' => [
            'Agrabad' => ['আগ্রাবাদ', 22.325, 91.813],
            'GEC Circle' => ['জিইসি মোড়', 22.359, 91.8218],
            'Panchlaish' => ['পাঁচলাইশ', 22.3637, 91.835],
            'Halishahar' => ['হালিশহর', 22.333, 91.787],
        ],
        'Sylhet' => [
            'Zindabazar' => ['জিন্দাবাজার', 24.8949, 91.8687],
            'Ambarkhana' => ['আম্বরখানা', 24.9084, 91.8721],
        ],
    ];

    public function run(): void
    {
        foreach (self::CITIES as $name => $bn) {
            City::query()->updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'name_bn' => $bn]);
        }

        foreach (self::SPECIALTIES as $name => $bn) {
            Specialty::query()->updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'name_bn' => $bn]);
        }

        foreach (self::AREAS as $city => $areas) {
            $cityId = City::query()->where('slug', Str::slug($city))->value('id');

            foreach ($areas as $name => [$bn, $lat, $lng]) {
                Area::query()->updateOrCreate(
                    ['city_id' => $cityId, 'slug' => Str::slug($name)],
                    ['name' => $name, 'name_bn' => $bn, 'latitude' => $lat, 'longitude' => $lng],
                );
            }
        }
    }
}
