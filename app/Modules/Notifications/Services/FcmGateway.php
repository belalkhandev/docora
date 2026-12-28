<?php

namespace App\Modules\Notifications\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Firebase Cloud Messaging. The server runs at Google, which tells Firebase who is asking, so there is no key to keep. */
final class FcmGateway
{
    private const string IDENTITY = 'http://metadata.google.internal/computeMetadata/v1/instance/service-accounts/default/token';

    private const string SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const string CACHE_KEY = 'push:fcm-token';

    /** Phones that removed the app, or got their token from another project. */
    private const array GONE = ['UNREGISTERED', 'SENDER_ID_MISMATCH'];

    public function isOn(): bool
    {
        return filled(config('docora.push.project'));
    }

    /**
     * @param  array<string, string>  $data
     * @return bool false when the phone cannot be reached any more
     */
    public function send(string $token, array $data): bool
    {
        $answer = Http::withToken($this->accessToken())
            ->acceptJson()->connectTimeout(5)->timeout(10)
            ->post(sprintf('https://fcm.googleapis.com/v1/projects/%s/messages:send', config('docora.push.project')), [
                'message' => ['token' => $token, 'data' => $data, 'android' => ['priority' => 'HIGH', 'ttl' => '43200s']],
            ]);

        if ($answer->failed() && $this->isGone($answer)) {
            return false;
        }

        if ($answer->status() === 401) {
            Cache::forget(self::CACHE_KEY);
        }

        $answer->throw();

        return true;
    }

    private function isGone(Response $answer): bool
    {
        return collect($answer->json('error.details'))->pluck('errorCode')->intersect(self::GONE)->isNotEmpty();
    }

    private function accessToken(): string
    {
        if ($token = Cache::get(self::CACHE_KEY)) {
            return $token;
        }

        $answer = Http::withHeaders(['Metadata-Flavor' => 'Google'])->connectTimeout(2)->timeout(5)
            ->get(self::IDENTITY, ['scopes' => self::SCOPE])->throw()->json();

        Cache::put(self::CACHE_KEY, $answer['access_token'], max(1, (int) $answer['expires_in'] - 300));

        return $answer['access_token'];
    }
}
