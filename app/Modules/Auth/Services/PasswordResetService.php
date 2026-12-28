<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Sms\Services\PhoneOtpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sets a password with a code sent by SMS: the first one of somebody who was added, or a new one for a forgotten one.
 * Admins cannot use it, and the answer is the same for a number without an account, so nobody can find out who is
 * registered.
 */
final readonly class PasswordResetService
{
    private const string PURPOSE = 'password_reset';

    public function __construct(private PhoneOtpService $otp) {}

    public function send(string $phone): int
    {
        if ($this->otp->secondsUntilResend($phone, self::PURPOSE) === 0) {
            $this->otp->issue($phone, self::PURPOSE, 'password', $this->find($phone) !== null);
        }

        return $this->otp->secondsUntilResend($phone, self::PURPOSE);
    }

    public function reset(string $phone, string $code, string $password): bool
    {
        if (! $this->otp->check($phone, self::PURPOSE, $code)) {
            return false;
        }

        $this->otp->consume($phone, self::PURPOSE);
        $user = $this->find($phone);

        if ($user === null) {
            return false;
        }

        DB::transaction(function () use ($user, $password): void {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
        });

        return true;
    }

    private function find(string $phone): ?User
    {
        return User::query()
            ->whereIn('phone', PhoneNumber::variants($phone))
            ->whereIn('role', [UserRole::Doctor->value, UserRole::Assistant->value, UserRole::Organization->value])
            ->where('is_active', true)
            ->first();
    }
}
