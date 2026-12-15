<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\NotificationSettings;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class AppointmentReminderService
{
    public function __construct(private AppointmentNotifier $notifier) {}

    public function sendDue(string $timing, ?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $date = ($timing === NotificationSettings::REMIND_SAME_DAY ? $now : $now->addDay())->toDateString();
        $doctors = [];
        $chambers = [];
        $sent = 0;

        Appointment::query()
            ->where('date', $date)
            ->where('status', AppointmentStatus::Confirmed->value)
            ->whereNotNull('serial')
            ->whereNull('reminded_at')
            ->orderBy('id')
            ->chunkById(200, function ($appointments) use ($timing, &$doctors, &$chambers, &$sent): void {
                foreach ($appointments as $appointment) {
                    $doctor = $doctors[$appointment->doctor_id] ??= Doctor::query()->find($appointment->doctor_id, ['id', 'title', 'first_name', 'last_name', 'notification_settings']);
                    $settings = $doctor ? NotificationSettings::from($doctor->notification_settings) : null;

                    if ($settings === null || ! $settings->reminderSms || $settings->reminderTiming !== $timing) {
                        continue;
                    }

                    $chamber = $chambers[$appointment->chamber_id] ??= Chamber::query()->find($appointment->chamber_id);

                    if ($chamber === null) {
                        continue;
                    }

                    $claimed = Appointment::query()->whereKey($appointment->id)->whereNull('reminded_at')->toBase()->update(['reminded_at' => now()]);

                    if ($claimed === 0) {
                        continue;
                    }

                    try {
                        $sent += $this->notifier->remind($appointment, $doctor, $chamber) ? 1 : 0;
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            });

        return $sent;
    }
}
