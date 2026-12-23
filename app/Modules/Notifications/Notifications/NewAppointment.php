<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\Auth\Models\User;
use Illuminate\Notifications\Notification;

/** Holds only the appointment's id, so what a person sees always follows their current access. */
final class NewAppointment extends Notification
{
    public function __construct(public readonly int $appointmentId) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['database'];
    }

    /** @return array{appointment_id: int} */
    public function toDatabase(User $user): array
    {
        return ['appointment_id' => $this->appointmentId];
    }
}
