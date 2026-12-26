<?php

namespace App\Modules\Sms\Services;

use App\Modules\Billing\Contracts\OnlinePaymentHandler;
use App\Modules\Billing\Enums\OnlinePaymentPurpose;
use App\Modules\Billing\Models\OnlinePayment;
use App\Modules\Billing\Services\OnlinePaymentService;
use App\Modules\Billing\Support\OnlineCustomer;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Sms\Support\SmsOwner;

final readonly class SmsCreditPayments implements OnlinePaymentHandler
{
    public function __construct(private OnlinePaymentService $payments, private SmsPurchaseService $purchases) {}

    public function start(SmsOwner $owner, float $amount): string
    {
        return $this->payments->start(
            OnlinePaymentPurpose::Sms,
            $owner->attributes(),
            [['key' => 'sms', 'label' => 'SMS credit', 'amount' => round($amount, 2)]],
            $owner->isOrganization()
                ? OnlineCustomer::organization(Organization::query()->findOrFail($owner->id))
                : OnlineCustomer::doctor(Doctor::query()->findOrFail($owner->id)),
        );
    }

    public function settle(OnlinePayment $payment, string $reference, ?string $problem): array
    {
        $owner = $payment->organization_id === null ? SmsOwner::doctor($payment->doctor_id) : SmsOwner::organization($payment->organization_id);

        return ['sms_purchase_id' => $this->purchases->recordOnline($owner, $payment->amount, $reference, $problem)->id];
    }

    public function returnUrl(OnlinePayment $payment): string
    {
        return route($payment->organization_id === null ? 'dashboard.sms.buy' : 'org.sms.buy');
    }
}
