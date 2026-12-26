<?php

namespace App\Modules\Organizations\Enums;

/** What a bill line charges for. Lab tests, and later pharmacy medicines, become further kinds. */
enum BillItemKind: string
{
    case Consultation = 'consultation';
    case Other = 'other';
}
