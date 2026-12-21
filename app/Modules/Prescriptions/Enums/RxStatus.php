<?php

namespace App\Modules\Prescriptions\Enums;

enum RxStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';
    case Voided = 'voided';
}
