<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorProfileService;
use App\Modules\Doctors\Support\DoctorScope;

final readonly class ProfileService
{
    public function __construct(
        private DoctorProfileService $profiles,
        private ChamberService $chambers,
    ) {}

    public function for(User $user, Doctor $doctor, DoctorScope $scope): array
    {
        $doctor->loadMissing(['specialties', 'translations']);
        $slugs = $doctor->specialties->pluck('slug');

        return [
            'user' => AuthUserData::fromModel($user)->toArray(),
            'doctor' => [
                ...array_diff_key($this->profiles->show($doctor)->toArray(), $scope->isAssistant() ? ['email' => true, 'phone' => true] : []),
                'id' => $doctor->id,
                'full_name' => $doctor->fullName(),
                'specialty' => $slugs->first(fn (string $slug): bool => config("docora.specialty_packs.{$slug}") !== null) ?? $slugs->first() ?? '',
                'specialty_name' => $doctor->specialtyNames(),
            ],
            'chambers' => collect($this->chambers->listFor($scope))->map(fn ($chamber) => $chamber->toArray())->all(),
            'permissions' => $scope->permissions ?? AssistantPermission::forDoctor(),
        ];
    }
}
