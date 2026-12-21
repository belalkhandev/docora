<?php

namespace App\Modules\Sms\Enums;

enum SmsType: string
{
    case Masking = 'masking';
    case NonMasking = 'non_masking';
}
