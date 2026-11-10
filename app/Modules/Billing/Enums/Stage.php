<?php

declare(strict_types=1);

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
