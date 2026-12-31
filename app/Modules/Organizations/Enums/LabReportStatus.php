<?php

namespace App\Modules\Organizations\Enums;

enum LabReportStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Released = 'released';
}
