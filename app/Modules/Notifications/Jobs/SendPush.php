<?php

namespace App\Modules\Notifications\Jobs;

use App\Modules\Auth\Models\DeviceToken;
use App\Modules\Notifications\Enums\PushKind;
use App\Modules\Notifications\Services\FcmGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** One phone at a time, so trying again for one never tells another twice. */
final class SendPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $deviceId, public PushKind $kind, public int $appointmentId)
    {
        $this->afterCommit();
    }

    public function handle(FcmGateway $fcm): void
    {
        $device = DeviceToken::query()->find($this->deviceId);

        // Signed out in the meantime.
        if ($device === null) {
            return;
        }

        if (! $fcm->send($device->token, ['kind' => $this->kind->value, 'id' => (string) $this->appointmentId])) {
            $device->delete();
        }
    }
}
