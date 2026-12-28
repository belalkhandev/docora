<?php

namespace App\Modules\Auth\Data;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use Spatie\LaravelData\Data;

final class MeData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public UserRole $role,
        public bool $contacts_verified,
        public ?array $doctor,
        public array $chambers,
        public array $permissions,
        public array $organizations = [],
    ) {}

    /** @param  list<array<string, mixed>>  $organizations */
    public static function fromModel(User $user, ?DoctorScope $scope, array $organizations = []): self
    {
        $base = AuthUserData::fromModel($user);
        $doctor = $scope === null ? null : Doctor::query()->find($scope->doctorId, ['id', 'title', 'first_name', 'last_name', 'status']);

        return new self(
            $base->id,
            $base->name,
            $base->email,
            $base->phone,
            $base->role,
            $base->contacts_verified,
            $doctor === null ? null : ['id' => $doctor->id, 'name' => $doctor->fullName(), 'status' => $doctor->status->value],
            $doctor === null ? [] : self::chambers($scope),
            match (true) {
                $scope === null => [],
                $scope->isAssistant() => $scope->permissions,
                default => AssistantPermission::forDoctor(),
            },
            $organizations,
        );
    }

    private static function chambers(DoctorScope $scope): array
    {
        return Chamber::query()
            ->where('doctor_id', $scope->doctorId)
            ->when($scope->chamberIds !== null, fn ($query) => $query->whereIn('id', $scope->chamberIds))
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Chamber $chamber): array => ['id' => $chamber->id, 'name' => $chamber->name])
            ->all();
    }
}
