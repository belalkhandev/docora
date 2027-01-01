<?php

namespace App\Modules\Organizations\Enums;

/** What a bill line charges for. Pharmacy medicines become one more kind later. */
enum BillItemKind: string
{
    case Consultation = 'consultation';
    case Lab = 'lab';
    case Package = 'package';
    case Accessory = 'accessory';
    case Other = 'other';
}
