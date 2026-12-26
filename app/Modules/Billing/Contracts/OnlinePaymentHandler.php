<?php

namespace App\Modules\Billing\Contracts;

use App\Modules\Billing\Models\OnlinePayment;

/**
 * What happens once EPS confirms the money for one kind of purchase.
 */
interface OnlinePaymentHandler
{
    /**
     * Record the money and hand over what it paid for. With a problem to look into, leave it for the team instead. Runs
     * inside the transaction that closes the payment, so it happens once.
     *
     * @return array<string, int> The payment column that points at the record it made.
     */
    public function settle(OnlinePayment $payment, string $reference, ?string $problem): array;

    /** The page the customer started from. */
    public function returnUrl(OnlinePayment $payment): string;
}
