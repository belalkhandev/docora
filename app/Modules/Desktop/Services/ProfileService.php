<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Services;

use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorProfileService;

final readonly class ProfileService
{
    public function __construct(
        private DoctorProfileService $profiles,
        private ChamberService $chambers,
    ) {}

    public function for(User $user, Doctor $doctor): array
    {
        $doctor->loadMissing(['specialty', 'translations']);

        return [
            'user' => AuthUserData::fromModel($user)->toArray(),
            'doctor' => [
                ...$this->profiles->show($doctor)->toArray(),
                'id' => $doctor->id,
                'full_name' => $doctor->fullName(),
                'specialty_name' => $doctor->specialty->name,
            ],
            'chambers' => collect($this->chambers->list($doctor->id))->map(fn ($chamber) => $chamber->toArray())->all(),
        ];
    }
}
