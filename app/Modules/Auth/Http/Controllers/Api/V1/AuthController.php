<?php

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Actions\VerifyCredentialsAction;
use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Data\MeData;
use App\Modules\Auth\Data\RegisterData;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\ContactVerificationService;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use App\Modules\Organizations\Services\OrgMemberships;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final class AuthController extends ApiController
{
    public function login(Request $request, LoginData $data, AuthService $auth, VerifyCredentialsAction $verify): JsonResponse
    {
        return $auth->respond($request, $verify->handle($data), 200, $data->remember, $data->device_name);
    }

    public function register(RegisterData $data, AuthService $auth): JsonResponse
    {
        return $this->created($auth->registerApi($data));
    }

    public function verify(Request $request, ContactVerificationService $verification, AuthService $auth): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Enter the 6-digit code.',
            'code.digits' => 'Enter all 6 digits of the code.',
        ]);
        $user = $request->user();

        if (! $verification->verify($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'That code is wrong or has expired. Request a new one.']);
        }

        return $this->ok(['user' => AuthUserData::fromModel($user->fresh()), 'redirect' => $auth->landingPath($user->fresh())]);
    }

    public function resendVerification(Request $request, ContactVerificationService $verification): JsonResponse
    {
        $user = $request->user();
        $wait = $verification->secondsUntilResend($user);

        if ($wait > 0) {
            throw ValidationException::withMessages(['code' => "Please wait {$wait} seconds before requesting another code."]);
        }

        $verification->issue($user);

        return $this->ok(['message' => 'A new code was sent to your email and phone.']);
    }

    public function me(Request $request, DoctorScopeResolver $scopes, OrgMemberships $memberships): JsonResponse
    {
        $user = $request->user();

        return $this->ok(MeData::fromModel($user, $scopes->find($user), $memberships->of($user)));
    }

    public function logout(Request $request, AuthService $auth): Response
    {
        $auth->logoutApi($request->user());

        return $this->noContent();
    }
}
