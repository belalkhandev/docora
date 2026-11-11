<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\DoctorBillingService;
use Illuminate\Console\Command;

final class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'billing:expire';

    protected $description = 'Stop online booking for doctors whose appointments subscription ended';

    public function handle(DoctorBillingService $billing): int
    {
        $this->info("Closed booking for {$billing->expire()} doctors.");

        return self::SUCCESS;
    }
}
