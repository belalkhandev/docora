<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Console;

use App\Modules\Prescriptions\Services\FollowUpReminderService;
use Illuminate\Console\Command;

final class SendFollowUpRemindersCommand extends Command
{
    protected $signature = 'prescriptions:follow-up-reminders';

    protected $description = 'Send follow-up visit reminders to patients by SMS and email';

    public function handle(FollowUpReminderService $reminders): int
    {
        $this->info("Follow-up reminders sent: {$reminders->sendDue()}");

        return self::SUCCESS;
    }
}
