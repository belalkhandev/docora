<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Mail\VerificationCodeMail;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Models\VerificationCode;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\PhoneOtpService;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Support\OtpCode;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * One OTP is sent to both the email and the phone; entering it verifies both.
 */
final class ContactVerificationService
{
    private const string CHANNEL = 'otp';

    private const int TTL_MINUTES = 10;

    private const int MAX_ATTEMPTS = 5;

    private const int RESEND_AFTER_SECONDS = 60;

    public function __construct(private readonly SmsService $sms, private readonly PhoneOtpService $phoneOtp) {}

    public function issue(User $user): void
    {
        $code = OtpCode::generate();

        VerificationCode::query()->updateOrCreate(
            ['user_id' => $user->id, 'channel' => self::CHANNEL],
            [
                'code_hash' => $this->hash($user, $code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
                'sent_at' => now(),
            ],
        );

        try {
            Mail::to($user->email)->send(new VerificationCodeMail($user->name, $code, self::TTL_MINUTES));
        } catch (Throwable $exception) {
            report($exception);
        }

        if (! $this->phoneOtp->allowSend((string) $user->phone)) {
            return;
        }

        try {
            $this->sms->sendNow(
                (string) $user->phone,
                SmsKind::Verification,
                config('app.name')." verification code: {$code}. It expires in ".self::TTL_MINUTES.' minutes.',
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function secondsUntilResend(User $user): int
    {
        $row = VerificationCode::query()->where(['user_id' => $user->id, 'channel' => self::CHANNEL])->first();

        if ($row === null) {
            return 0;
        }

        return max(0, self::RESEND_AFTER_SECONDS - (int) $row->sent_at->diffInSeconds(now(), true));
    }

    public function verify(User $user, string $code): bool
    {
        $row = VerificationCode::query()->where(['user_id' => $user->id, 'channel' => self::CHANNEL])->first();

        if ($row === null || $row->expires_at->isPast() || $row->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        $row->increment('attempts');

        if (! hash_equals($row->code_hash, $this->hash($user, trim($code)))) {
            return false;
        }

        $user->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now()])->save();
        $row->delete();

        return true;
    }

    public function maskedEmail(User $user): string
    {
        [$local, $domain] = explode('@', (string) $user->email, 2) + [1 => ''];

        return mb_substr($local, 0, 2).str_repeat('•', max(1, mb_strlen($local) - 2)).'@'.$domain;
    }

    public function maskedPhone(User $user): string
    {
        $phone = (string) $user->phone;

        return str_repeat('•', max(0, strlen($phone) - 3)).substr($phone, -3);
    }

    private function hash(User $user, string $code): string
    {
        return hash_hmac('sha256', "{$user->id}|".self::CHANNEL."|{$code}", (string) config('app.key'));
    }
}
