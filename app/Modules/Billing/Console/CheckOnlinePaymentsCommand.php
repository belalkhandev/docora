<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\OnlinePaymentService;
use Illuminate\Console\Command;

final class CheckOnlinePaymentsCommand extends Command
{
    protected $signature = 'billing:check-online-payments';

    protected $description = 'Settle EPS payments whose customer paid but did not come back to the site';

    public function handle(OnlinePaymentService $payments): int
    {
        if ($payments->enabled()) {
            $this->info("Settled {$payments->checkOpen()} online payments.");
        }

        return self::SUCCESS;
    }
}
