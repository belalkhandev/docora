<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorProfileService;
use App\Modules\Doctors\Services\DoctorSignature;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Services\PrescriptionPadService;
use App\Modules\Prescriptions\Services\SpecialtyPacks;

final readonly class ProfileService
{
    public function __construct(
        private DoctorProfileService $profiles,
        private ChamberService $chambers,
        private PrescriptionPadService $pads,
        private SpecialtyPacks $packs,
        private OrganizationDirectory $organizations,
        private DoctorSignature $signature,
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

    /** What a device needs besides, to draw and print a prescription and to list medicines as the server does. */
    public function forOffline(User $user, Doctor $doctor, DoctorScope $scope): array
    {
        $organizationIds = $this->organizations->catalogOrgIdsFor($doctor->id);
        $mayPrint = $scope->can(AssistantPermission::PrescriptionsView);

        return [
            ...$this->for($user, $doctor, $scope),
            'pad' => [
                'doctor' => [...$this->pads->doctor($scope), ...($mayPrint ? ['signature' => $this->signature->dataUri($doctor)] : [])],
                'letterheads' => (object) $this->organizations->letterheadsFor($doctor->id),
            ],
            'packs' => $this->packs->for($doctor->id),
            'medicine_organizations' => [
                'names' => (object) $this->organizations->names($organizationIds),
                'first' => $this->organizations->priorityCatalogOrgIds($organizationIds),
            ],
        ];
    }
}
