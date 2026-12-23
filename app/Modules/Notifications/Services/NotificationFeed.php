<?php

namespace App\Modules\Notifications\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Notifications\Data\NotificationData;
use App\Modules\Notifications\Events\NotificationsChanged;
use App\Modules\Notifications\Notifications\NewAppointment;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

final readonly class NotificationFeed
{
    private const int SHOWN = 20;

    /** How far back unread notifications are counted. */
    private const int COUNTED = 200;

    public function __construct(private VisibleAppointments $visible) {}

    /**
     * What the bell needs to run in the browser, or null to hide it.
     *
     * @return array{list_url: string, channel: string, realtime: array{key: string, host: string, port: int, tls: bool}|null}|null
     */
    public function bell(?User $user): ?array
    {
        if ($user === null || ! $this->visible->allowed($user)) {
            return null;
        }

        return [
            'list_url' => $this->visible->listUrl($user),
            'channel' => 'private-'.NotificationsChanged::channel($user->id),
            'realtime' => $this->realtime(),
        ];
    }

    /** @return array{items: list<NotificationData>, unread: int} */
    public function latest(User $user): array
    {
        [$rows, $appointments] = $this->rows($user);

        return [
            'items' => $rows->take(self::SHOWN)->map(fn (DatabaseNotification $row): NotificationData => $this->item($user, $row, $appointments[$row->data['appointment_id']]))->values()->all(),
            'unread' => $rows->whereNull('read_at')->count(),
        ];
    }

    public function read(User $user, string $id): void
    {
        $user->notifications()->findOrFail($id)->markAsRead();
    }

    public function readAll(User $user): void
    {
        [$rows] = $this->rows($user);

        $user->unreadNotifications()->whereIn('id', $rows->whereNull('read_at')->pluck('id'))->update(['read_at' => now()]);
    }

    /**
     * The person's newest notifications about appointments they can still see, with those appointments by id.
     *
     * @return array{Collection<int, DatabaseNotification>, Collection<int, Appointment>}
     */
    private function rows(User $user): array
    {
        $query = $this->visible->for($user);

        if ($query === null) {
            return [new Collection, new Collection];
        }

        $rows = $user->notifications()->where('type', NewAppointment::class)->limit(self::COUNTED)->get();
        $appointments = $query
            ->whereIn('id', $rows->pluck('data.appointment_id'))
            ->with(['chamber:id,name', 'doctor:id,title,first_name,last_name'])
            ->get()
            ->keyBy('id');

        return [$rows->filter(fn (DatabaseNotification $row): bool => $appointments->has($row->data['appointment_id'])), $appointments];
    }

    private function item(User $user, DatabaseNotification $row, Appointment $appointment): NotificationData
    {
        return new NotificationData(
            id: $row->id,
            read: $row->read_at !== null,
            patient_name: $appointment->patient_name,
            status: $appointment->status,
            chamber_name: $appointment->chamber->name,
            doctor_name: $user->hasRole(UserRole::Organization) ? $appointment->doctor->fullName() : null,
            date: $appointment->date->toDateString(),
            created_at: $row->created_at->toIso8601String(),
            url: $this->visible->url($user, $appointment->id),
        );
    }

    /** @return array{key: string, host: string, port: int, tls: bool}|null */
    private function realtime(): ?array
    {
        $reverb = config('broadcasting.connections.reverb');

        if (config('broadcasting.default') !== 'reverb' || blank($reverb['key']) || blank($reverb['options']['host'])) {
            return null;
        }

        return [
            'key' => $reverb['key'],
            'host' => $reverb['options']['host'],
            'port' => (int) $reverb['options']['port'],
            'tls' => $reverb['options']['scheme'] === 'https',
        ];
    }
}
