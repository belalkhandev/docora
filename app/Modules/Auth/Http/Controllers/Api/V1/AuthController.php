<?php

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Actions\VerifyCredentialsAction;
use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Data\MeData;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\ContactVerificationService;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use App\Modules\Organizations\Services\OrgMemberships;
use App\Modules\Sms\Support\OtpCode;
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

    public function verify(Request $request, ContactVerificationService $verification, AuthService $auth): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:'.OtpCode::LENGTH]], [
            'code.required' => __('auth::messages.verify_page.required'),
            'code.digits' => __('auth::messages.verify_page.digits'),
        ]);
        $user = $request->user();

        if (! $verification->verify($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => __('auth::messages.verify_page.wrong')]);
        }

        return $this->ok(['user' => AuthUserData::fromModel($user->fresh()), 'redirect' => $auth->landingPath($user->fresh())]);
    }

    public function resendVerification(Request $request, ContactVerificationService $verification): JsonResponse
    {
        $user = $request->user();
        $wait = $verification->secondsUntilResend($user);

        if ($wait > 0) {
            throw ValidationException::withMessages(['code' => __('auth::messages.verify_page.wait', ['seconds' => ui_number($wait, 0)])]);
        }

        $verification->issue($user);

        return $this->ok(['message' => __('auth::messages.verify_page.sent')]);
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
