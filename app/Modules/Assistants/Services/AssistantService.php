<?php

namespace App\Modules\Assistants\Services;

use App\Modules\Assistants\Data\AssistantData;
use App\Modules\Assistants\Data\AssistantInputData;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AssistantService
{
    public function __construct(private readonly SmsService $sms) {}

    public function list(DoctorScope $scope): array
    {
        return Assistant::query()
            ->where('doctor_id', $scope->doctorId)
            ->with(['user:id,name,email,phone', 'chambers:id'])
            ->orderBy('id')
            ->get()
            ->map(AssistantData::fromModel(...))
            ->all();
    }

    public function create(DoctorScope $scope, AssistantInputData $data): AssistantData
    {
        $chamberIds = $this->ownedChambers($scope, $data->chamber_ids);

        // Nobody is told this one. They set their own with a code sent to their phone.
        $password = $data->password ?? Str::password(32);

        return DB::transaction(function () use ($scope, $data, $chamberIds, $password): AssistantData {
            $user = User::query()->create([
                'name' => $data->name,
                'email' => $data->email,
                'phone' => $data->phone,
                'password' => $password,
                'role' => UserRole::Assistant,
            ]);

            $assistant = Assistant::query()->create([
                'doctor_id' => $scope->doctorId,
                'user_id' => $user->id,
                'permissions' => AssistantPermission::resolve($data->permissions),
            ]);
            $assistant->chambers()->sync($chamberIds);

            $this->sms->queue(
                $data->phone,
                SmsKind::Invitation,
                'You were added as an assistant on Docora. Set your password with this phone number: '.url('/start'),
            );

            return AssistantData::fromModel($assistant->load(['user', 'chambers:id']));
        });
    }

    public function update(DoctorScope $scope, int $id, AssistantInputData $data): AssistantData
    {
        $chamberIds = $this->ownedChambers($scope, $data->chamber_ids);

        return DB::transaction(function () use ($scope, $id, $data, $chamberIds): AssistantData {
            $assistant = Assistant::query()->where('doctor_id', $scope->doctorId)->with('user')->findOrFail($id);

            $assistant->user->fill(array_filter([
                'name' => $data->name,
                'email' => $data->email,
                'phone' => $data->phone,
                'password' => $data->password,
            ]))->save();

            if ($data->permissions !== null) {
                $assistant->update(['permissions' => AssistantPermission::resolve($data->permissions)]);
            }

            $assistant->chambers()->sync($chamberIds);

            return AssistantData::fromModel($assistant->load(['user', 'chambers:id']));
        });
    }

    public function delete(DoctorScope $scope, int $id): void
    {
        $assistant = Assistant::query()->where('doctor_id', $scope->doctorId)->findOrFail($id);

        $assistant->user()->delete();
    }

    private function ownedChambers(DoctorScope $scope, array $ids): array
    {
        $owned = Chamber::query()->where('doctor_id', $scope->doctorId)->whereIn('id', $ids)->pluck('id')->all();

        if (count($owned) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['chamber_ids' => __('assistants::messages.invalid_chambers')]);
        }

        return $owned;
    }
}
