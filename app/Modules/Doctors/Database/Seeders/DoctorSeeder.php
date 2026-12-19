<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Database\Seeders;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Actions\RefreshCatalogCountsAction;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Hospitals\Models\Hospital;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class DoctorSeeder extends Seeder
{
    public function run(SyncDoctorIndexAction $sync, RefreshCatalogCountsAction $counts): void
    {
        $specialties = Specialty::query()->pluck('id', 'name');
        $cities = City::query()->pluck('id', 'name');
        $hospitals = Hospital::query()->pluck('id', 'slug');

        foreach ($this->mock()['doctors'] as $index => $row) {
            $user = User::query()->updateOrCreate(['email' => $index === 0 ? 'doctor@docora.test' : str_replace('mediprofile.test', 'docora.test', $row['email'])], [
                'name' => trim("{$row['title']} {$row['firstName']} {$row['lastName']}"),
                'phone' => preg_replace('/\D/', '', $row['phone']),
                'password' => 'password',
                'role' => UserRole::Doctor,
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now()])->save();

            $doctor = Doctor::query()->updateOrCreate(['slug' => $row['slug']], [
                'user_id' => $user->id,
                'title' => $row['title'],
                'first_name' => $row['firstName'],
                'last_name' => $row['lastName'],
                'degrees' => $row['degrees'],
                'headline' => $row['headline'],
                'bio' => $row['bio'],
                'email' => str_replace('mediprofile.test', 'docora.test', $row['email']),
                'phone' => $row['phone'],
                'profile_photo_url' => $row['profilePhotoUrl'],
                'registration_number' => $row['registrationNumber'],
                'years_of_experience' => $row['yearsOfExperience'],
                'currency' => $row['currency'],
                'languages' => $row['languages'],
                'services' => $row['services'],
                'education' => $row['education'],
                'experience' => $row['experience'],
                'social' => $row['social'],
                'rating' => $row['rating'],
                'reviews_count' => $row['reviewCount'],
                'status' => $row['status'],
                'published_at' => $row['status'] === 'published' ? $row['createdAt'] : null,
                'profile_paid_at' => $row['status'] === 'published' ? now() : null,
                'appointments_until' => $row['status'] === 'published' ? now()->addYear() : null,
                'prescriptions_until' => $row['status'] === 'published' ? now()->addYear() : null,
            ]);

            $doctor->syncSpecialties([$specialties[$row['specialty']]]);

            if ($row['bn']) {
                $doctor->translations()->updateOrCreate(['locale' => 'bn'], [
                    'full_name' => $row['bn']['fullName'],
                    'headline' => $row['bn']['headline'],
                    'bio' => $row['bn']['bio'],
                    'services' => $row['bn']['services'],
                ]);
            }

            $doctor->chambers()->delete();

            foreach ($row['chambers'] as $position => $chamber) {
                $area = Area::query()
                    ->where('city_id', $cities[$chamber['city']])
                    ->where('slug', Str::slug($chamber['area']))
                    ->first();

                Chamber::query()->create([
                    'doctor_id' => $doctor->id,
                    'hospital_id' => $chamber['hospitalSlug'] ? ($hospitals[$chamber['hospitalSlug']] ?? null) : null,
                    'area_id' => $area->id,
                    'name' => $chamber['name'],
                    'address' => $chamber['address'],
                    'phone' => $chamber['phone'],
                    'fee' => $chamber['fee'],
                    'slot_minutes' => $chamber['slotMinutes'],
                    'daily_limit' => $chamber['booking']['dailyLimit'],
                    'advance_days' => $chamber['booking']['advanceDays'],
                    'auto_confirm' => $chamber['booking']['autoConfirm'],
                    'schedule' => array_map(fn (array $day): array => [
                        'day' => $day['day'],
                        'is_open' => $day['isOpen'],
                        'opens_at' => $day['opensAt'],
                        'closes_at' => $day['closesAt'],
                    ], $chamber['schedule']),
                    'latitude' => $area->latitude,
                    'longitude' => $area->longitude,
                    'position' => $position,
                ]);
            }

            $sync->handle($doctor);
        }

        $counts->handle();
    }

    private function mock(): array
    {
        return json_decode(file_get_contents(database_path('seeders/data/mock.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
