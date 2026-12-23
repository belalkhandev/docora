<?php

namespace App\Modules\Notifications\Jobs;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Notifications\Events\NotificationsChanged;
use App\Modules\Notifications\Notifications\NewAppointment;
use App\Modules\Notifications\Services\AppointmentRecipients;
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

    public function handle(AppointmentRecipients $recipients): void
    {
        $appointment = Appointment::query()->find($this->appointmentId);

        if ($appointment === null) {
            return;
        }

        $users = $recipients->for($appointment, $this->addedBy);

        if ($users->isEmpty()) {
            return;
        }

        $users->reject($this->alreadyNotified(...))->each(fn (User $user) => $user->notifyNow(new NewAppointment($this->appointmentId)));

        rescue(fn () => event(new NotificationsChanged($users->modelKeys())));
    }

    private function alreadyNotified(User $user): bool
    {
        return $user->notifications()->where('type', NewAppointment::class)->where('data->appointment_id', $this->appointmentId)->exists();
    }
}
