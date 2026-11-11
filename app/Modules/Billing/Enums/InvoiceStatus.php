<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum InvoiceStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Rejected = 'rejected';
}
