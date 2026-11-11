<?php

declare(strict_types=1);

namespace App\Modules\Sms\Enums;

enum SmsType: string
{
    case Masking = 'masking';
    case NonMasking = 'non_masking';
}
