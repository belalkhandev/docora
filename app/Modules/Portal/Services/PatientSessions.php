<?php

namespace App\Modules\Portal\Services;

use App\Modules\Portal\Models\PatientSession;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Sign-ins of patients in the app. A patient is a mobile number, not a user, so these tokens are kept apart from the
 * ones of doctors and staff and never open an address of theirs.
 */
final class PatientSessions
{
    /** The app tells a patient's token from a staff token by this. */
    public const string PREFIX = 'patient_';

    /** Mobile numbers get new owners, so a phone that is not used for this long has to sign in again. */
    private const int IDLE_DAYS = 90;

    public function start(string $phone, ?string $deviceName): string
    {
        PatientSession::query()->where('last_used_at', '<', $this->oldest())->delete();

        $token = self::PREFIX.Str::random(48);
        PatientSession::query()->create([
            'phone' => $phone,
            'token_hash' => $this->hash($token),
            'device_name' => $deviceName,
            'last_used_at' => now(),
        ]);

        return $token;
    }

    public function find(?string $token): ?PatientSession
    {
        if ($token === null || ! str_starts_with($token, self::PREFIX)) {
            return null;
        }

        $session = PatientSession::query()->where('token_hash', $this->hash($token))->where('last_used_at', '>=', $this->oldest())->first();

        if ($session !== null && $session->last_used_at->lt(now()->subHour())) {
            $session->update(['last_used_at' => now()]);
        }

        return $session;
    }

    /** @return list<int> the sign-ins of a number that still work */
    public function idsOf(string $phone): array
    {
        return PatientSession::query()->where('phone', $phone)->where('last_used_at', '>=', $this->oldest())->pluck('id')->all();
    }

    private function oldest(): CarbonInterface
    {
        return now()->subDays(self::IDLE_DAYS);
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
