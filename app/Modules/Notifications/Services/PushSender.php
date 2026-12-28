<?php

namespace App\Modules\Notifications\Services;

use App\Modules\Auth\Models\DeviceToken;
use App\Modules\Notifications\Enums\PushKind;
use App\Modules\Notifications\Jobs\SendPush;
use App\Modules\Portal\Services\PatientSessions;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tells phones that something happened to an appointment. Only the kind and the appointment's id leave the server, so no
 * name or date passes through Google.
 */
final readonly class PushSender
{
    public function __construct(private FcmGateway $fcm, private PatientSessions $sessions) {}

    /** @param  list<int>  $userIds */
    public function toUsers(array $userIds, PushKind $kind, int $appointmentId): void
    {
        $this->queue(DeviceToken::query()->whereIn('user_id', $userIds), $kind, $appointmentId);
    }

    public function toPatient(string $phone, PushKind $kind, int $appointmentId): void
    {
        $this->queue(DeviceToken::query()->whereIn('patient_session_id', $this->sessions->idsOf($phone)), $kind, $appointmentId);
    }

    /** @param  Builder<DeviceToken>  $devices */
    private function queue(Builder $devices, PushKind $kind, int $appointmentId): void
    {
        if (! $this->fcm->isOn()) {
            return;
        }

        // The app cannot show a push on an iPhone yet.
        $devices->where('platform', 'android')->pluck('id')
            ->each(fn (int $id) => SendPush::dispatch($id, $kind, $appointmentId));
    }
}
