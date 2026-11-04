<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Data\RegisterData;
use App\Modules\Auth\Services\AuthService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AuthController extends ApiController
{
    public function login(LoginData $data, AuthService $auth): JsonResponse
    {
        return $this->ok($auth->loginApi($data));
    }

    public function register(RegisterData $data, AuthService $auth): JsonResponse
    {
        return $this->created($auth->registerApi($data));
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok(AuthUserData::fromModel($request->user()));
    }

    public function logout(Request $request, AuthService $auth): Response
    {
        $auth->logoutApi($request->user());

        return $this->noContent();
    }
}
