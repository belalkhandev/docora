<?php

namespace App\Modules\Billing\Enums;

enum OnlinePaymentStatus: string
{
    case Open = 'open';
    case Paid = 'paid';
    case Review = 'review';
    case Expired = 'expired';
}
