<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Organizations\Services\OrgBillingService;
use Illuminate\Console\Command;

final class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'billing:expire';

    protected $description = 'Stop online booking for doctors whose appointments subscription ended';

    public function handle(DoctorBillingService $billing, OrgBillingService $organizations): int
    {
        $this->info("Closed booking for {$billing->expire()} doctors.");

        if (config('b2b.enabled')) {
            $this->info("Rechecked {$organizations->expireSeats()} doctors on ended organization seats.");
            $this->info("Sent {$organizations->sendExpiryReminders()} seat expiry reminders.");
        }

        return self::SUCCESS;
    }
}
