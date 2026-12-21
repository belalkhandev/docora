<?php

namespace App\Modules\Billing\Enums;

enum Stage: string
{
    case Profile = 'profile';
    case Payment = 'payment';
    case Verifying = 'verifying';
    case Review = 'review';
    case Suspended = 'suspended';
    case Active = 'active';
}
