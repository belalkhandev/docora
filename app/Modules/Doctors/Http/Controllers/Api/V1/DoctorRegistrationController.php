<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Api\V1;

use App\Modules\Auth\Services\AuthService;
use App\Modules\Doctors\Actions\RegisterDoctorAction;
use App\Modules\Doctors\Data\RegisterDoctorData;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

final class DoctorRegistrationController extends ApiController
{
    public function __invoke(RegisterDoctorData $data, RegisterDoctorAction $register, AuthService $auth): JsonResponse
    {
        return $this->created($auth->issueToken($register->handle($data), $data->device_name));
    }
}
