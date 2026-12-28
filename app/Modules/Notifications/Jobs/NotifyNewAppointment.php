<?php

namespace App\Modules\Notifications\Jobs;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Notifications\Enums\PushKind;
use App\Modules\Notifications\Events\NotificationsChanged;
use App\Modules\Notifications\Notifications\NewAppointment;
use App\Modules\Notifications\Services\AppointmentRecipients;
use App\Modules\Notifications\Services\PushSender;
use App\Modules\Notifications\Services\VisibleAppointments;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class NotifyNewAppointment implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(public int $appointmentId, public ?int $addedBy)
    {
        $this->afterCommit();
    }

    public function handle(AppointmentRecipients $recipients, VisibleAppointments $visible, PushSender $push): void
    {
        $appointment = Appointment::query()->find($this->appointmentId);

        if ($appointment === null) {
            return;
        }

        $users = $recipients->for($appointment, $this->addedBy);

        if ($users->isEmpty()) {
            return;
        }

        $new = $users->reject($this->alreadyNotified(...));
        $new->each(fn (User $user) => $user->notifyNow(new NewAppointment($this->appointmentId)));

        rescue(fn () => event(new NotificationsChanged($users->modelKeys())));

        $push->toUsers($new->filter(fn (User $user): bool => $this->canOpen($user, $visible))->modelKeys(), PushKind::NewAppointment, $this->appointmentId);
    }

    /** A doctor whose plan ended sees no appointments, and neither do the assistants. */
    private function canOpen(User $user, VisibleAppointments $visible): bool
    {
        return $user->hasRole(UserRole::Organization) || $visible->for($user)?->whereKey($this->appointmentId)->exists() === true;
    }

    private function alreadyNotified(User $user): bool
    {
        return $user->notifications()->where('type', NewAppointment::class)->where('data->appointment_id', $this->appointmentId)->exists();
    }
}
