<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\OnlinePaymentHandler;
use App\Modules\Billing\Enums\OnlinePaymentPurpose;
use App\Modules\Billing\Models\OnlinePayment;
use App\Modules\Billing\Support\OnlineCustomer;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Validation\ValidationException;

final readonly class DoctorPlanPayments implements OnlinePaymentHandler
{
    public function __construct(private OnlinePaymentService $payments, private DoctorBillingService $billing) {}

    /** @param  list<string>  $features */
    public function start(Doctor $doctor, array $features, int $months): string
    {
        $items = $this->billing->payableItems($doctor, $features, $months);

        if (array_sum(array_column($items, 'amount')) <= 0) {
            throw ValidationException::withMessages(['features' => 'There is nothing to pay online for this plan.']);
        }

        return $this->payments->start(OnlinePaymentPurpose::Plan, ['doctor_id' => $doctor->id], $items, OnlineCustomer::doctor($doctor));
    }

    public function settle(OnlinePayment $payment, string $reference, ?string $problem): array
    {
        return ['doctor_invoice_id' => $this->billing->recordOnline($payment->doctor_id, $payment->items, $payment->amount, $reference, $problem)->id];
    }

    public function returnUrl(OnlinePayment $payment): string
    {
        return route('dashboard.billing.index');
    }
}
