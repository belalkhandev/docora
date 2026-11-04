<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Actions;

use App\Modules\Auth\Actions\RegisterUserAction;
use App\Modules\Auth\Data\RegisterData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Data\RegisterDoctorData;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class RegisterDoctorAction
{
    public function __construct(
        private RegisterUserAction $register,
        private SyncDoctorIndexAction $index,
    ) {}

    public function handle(RegisterDoctorData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = $this->register->handle(
                new RegisterData(
                    name: "Dr. {$data->first_name} {$data->last_name}",
                    email: $data->email,
                    phone: $data->phone,
                    password: $data->password,
                ),
                UserRole::Doctor,
            );

            $doctor = Doctor::query()->create([
                'user_id' => $user->id,
                'slug' => $this->uniqueSlug($data),
                'specialty_id' => Specialty::query()->where('slug', $data->specialty)->value('id'),
                'title' => 'Dr.',
                'first_name' => $data->first_name,
                'last_name' => $data->last_name,
                'degrees' => 'MBBS',
                'email' => $data->email,
                'phone' => $data->phone,
                'registration_number' => $data->registration_number,
                'languages' => ['Bangla', 'English'],
                'services' => [],
                'education' => [],
                'experience' => [],
                'social' => ['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''],
                'status' => DoctorStatus::Pending,
            ]);

            $this->index->handle($doctor);

            return $user;
        });
    }

    private function uniqueSlug(RegisterDoctorData $data): string
    {
        $base = Str::slug("dr {$data->first_name} {$data->last_name}") ?: 'doctor';
        $slug = $base;
        $counter = 2;

        while (Doctor::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
