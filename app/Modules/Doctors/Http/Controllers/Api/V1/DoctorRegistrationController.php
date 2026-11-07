<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Api\V1;

use App\Modules\Auth\Services\AuthService;
use App\Modules\Doctors\Actions\RegisterDoctorAction;
use App\Modules\Doctors\Data\RegisterDoctorData;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DoctorRegistrationController extends ApiController
{
    public function __invoke(Request $request, RegisterDoctorData $data, RegisterDoctorAction $register, AuthService $auth): JsonResponse
    {
        return $auth->respond($request, $register->handle($data), 201, false, $data->device_name);
    }
}
