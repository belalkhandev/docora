<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Billing\Contracts\OnlinePaymentHandler;
use App\Modules\Billing\Enums\OnlinePaymentPurpose;
use App\Modules\Billing\Models\OnlinePayment;
use App\Modules\Billing\Services\OnlinePaymentService;
use App\Modules\Billing\Support\OnlineCustomer;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Validation\ValidationException;

final readonly class OrgSeatPayments implements OnlinePaymentHandler
{
    public function __construct(private OnlinePaymentService $payments, private OrgBillingService $billing) {}

    /** @param  array{kind: string, feature?: string, seats?: int, months?: int, covers_profile_fee?: bool, subscription_id?: int}  $order */
    public function start(OrgScope $scope, array $order): string
    {
        $details = $this->billing->payable($scope, $order);

        if ($details['total'] <= 0) {
            throw ValidationException::withMessages(['method' => 'There is nothing to pay online for this order.']);
        }

        return $this->payments->start(
            OnlinePaymentPurpose::Seats,
            ['organization_id' => $scope->organizationId()],
            $details['items'],
            OnlineCustomer::organization($scope->organization),
            ['kind' => $details['kind'], 'subscription_id' => $details['subscription_id'], 'submitted_by' => $scope->userId, 'order' => $details['meta']],
        );
    }

    public function settle(OnlinePayment $payment, string $reference, ?string $problem): array
    {
        $order = $payment->meta;

        return ['organization_invoice_id' => $this->billing->recordOnline($payment->organization_id, [
            'subscription_id' => $order['subscription_id'],
            'submitted_by' => $order['submitted_by'],
            'kind' => $order['kind'],
            'items' => $payment->items,
            'meta' => $order['order'],
            'total' => $payment->amount,
        ], $reference, $problem)->id];
    }

    public function returnUrl(OnlinePayment $payment): string
    {
        return route('org.billing.index');
    }
}
