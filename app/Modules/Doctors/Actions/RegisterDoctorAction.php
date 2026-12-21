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
use App\Modules\Doctors\Enums\DoctorType;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final readonly class RegisterDoctorAction
{
    public function __construct(
        private RegisterUserAction $register,
        private SyncDoctorIndexAction $index,
        private ContactVerificationService $verification,
    ) {}

    public function handle(RegisterDoctorData $data, bool $sendCode = true): User
    {
        [$firstName, $lastName] = $data->nameParts();

        [$user, $doctor] = DB::transaction(function () use ($data, $firstName, $lastName): array {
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
                'title' => $data->title,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'gender' => $data->gender,
                'degrees' => '',
                'email' => $data->email,
                'phone' => $data->phone,
                'registration_number' => $data->registration_number,
                'type' => DoctorType::from($data->doctor_type),
                'languages' => ['Bangla', 'English'],
                'services' => [],
                'education' => [],
                'experience' => [],
                'social' => ['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''],
                'status' => DoctorStatus::Pending,
            ]);

            $this->index->handle($doctor);

            return [$user, $doctor];
        });

        if ($data->bmdc_certificate !== null) {
            $this->attachCertificate($user, $doctor, $data->bmdc_certificate);
        }

        if ($sendCode) {
            $this->verification->issue($user);
        }

        return $user;
    }

    private function attachCertificate(User $user, Doctor $doctor, UploadedFile $certificate): void
    {
        $path = false;

        try {
            $path = $certificate->store("doctors/{$doctor->id}/bmdc", 'local');

            if ($path === false) {
                throw new RuntimeException('The BMDC certificate could not be stored.');
            }

            $doctor->update(['bmdc_certificate_path' => $path]);
        } catch (Throwable $exception) {
            report($exception);

            DB::transaction(function () use ($user, $doctor): void {
                $doctor->delete();
                $user->delete();
            });

            if ($path !== false) {
                Storage::disk('local')->delete($path);
            }

            throw ValidationException::withMessages(['bmdc_certificate' => 'We could not save your certificate. Please try again.']);
        }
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
