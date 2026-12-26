<?php

namespace App\Modules\Billing\Enums;

use App\Modules\Billing\Contracts\OnlinePaymentHandler;
use App\Modules\Billing\Services\DoctorPlanPayments;
use App\Modules\Organizations\Services\OrgSeatPayments;
use App\Modules\Sms\Services\SmsCreditPayments;

enum OnlinePaymentPurpose: string
{
    case Plan = 'plan';
    case Seats = 'seats';
    case Sms = 'sms';

    public function handler(): OnlinePaymentHandler
    {
        return app(match ($this) {
            self::Plan => DoctorPlanPayments::class,
            self::Seats => OrgSeatPayments::class,
            self::Sms => SmsCreditPayments::class,
        });
    }
}
