<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Actions;

use App\Modules\Auth\Actions\RegisterUserAction;
use App\Modules\Auth\Data\RegisterData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\ContactVerificationService;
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
        private ContactVerificationService $verification,
    ) {}

    public function handle(RegisterDoctorData $data): User
    {
        [$firstName, $lastName] = $data->nameParts();

        $user = DB::transaction(function () use ($data, $firstName, $lastName): User {
            $user = $this->register->handle(
                new RegisterData(
                    name: trim("{$data->title} {$firstName} {$lastName}"),
                    email: $data->email,
                    phone: $data->phone,
                    password: $data->password,
                ),
                UserRole::Doctor,
            );

            $doctor = Doctor::query()->create([
                'user_id' => $user->id,
                'slug' => $this->uniqueSlug($firstName, $lastName),
                'specialty_id' => null,
                'title' => $data->title,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'gender' => $data->gender,
                'degrees' => '',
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

        $this->verification->issue($user);

        return $user;
    }

    private function uniqueSlug(string $firstName, string $lastName): string
    {
        $base = Str::slug("dr {$firstName} {$lastName}") ?: 'doctor';
        $slug = $base;
        $counter = 2;

        while (Doctor::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
