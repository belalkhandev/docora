<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Support;

use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Models\Doctor;

final class DoctorScopeResolver
{
    public function resolve(?User $user): DoctorScope
    {
        abort_if($user === null, 401);

        $scope = $this->find($user);

        abort_if($scope === null, 403);

        return $scope;
    }

    public function find(User $user): ?DoctorScope
    {
        return match ($user->role) {
            UserRole::Doctor => $this->forDoctor($user),
            UserRole::Assistant => $this->forAssistant($user),
            default => null,
        };
    }

    private function forDoctor(User $user): ?DoctorScope
    {
        $id = Doctor::query()->where('user_id', $user->id)->value('id');

        return $id ? new DoctorScope($id, userId: $user->id) : null;
    }

    private function forAssistant(User $user): ?DoctorScope
    {
        $assistant = Assistant::query()->where('user_id', $user->id)->with('chambers:id')->first();

        return $assistant
            ? new DoctorScope($assistant->doctor_id, $assistant->chambers->pluck('id')->all(), $assistant->grantedPermissions(), $user->id)
            : null;
    }
}
