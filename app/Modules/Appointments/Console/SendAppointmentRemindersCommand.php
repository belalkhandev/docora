<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Console;

use App\Modules\Appointments\Services\AppointmentReminderService;
use App\Modules\Doctors\Support\NotificationSettings;
use Illuminate\Console\Command;

final class SendAppointmentRemindersCommand extends Command
{
    protected $signature = 'appointments:reminders {timing : day_before or same_day}';

    protected $description = 'Send appointment reminder SMS to patients with a confirmed serial';

    public function handle(AppointmentReminderService $reminders): int
    {
        $timing = (string) $this->argument('timing');

        if (! in_array($timing, NotificationSettings::REMINDER_TIMINGS, true)) {
            $this->error('Timing must be day_before or same_day.');

            return self::INVALID;
        }

        $this->info("Appointment reminders sent: {$reminders->sendDue($timing)}");

        return self::SUCCESS;
    }
}
