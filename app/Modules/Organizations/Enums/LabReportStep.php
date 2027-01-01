<?php

namespace App\Modules\Organizations\Enums;

enum LabReportStep: string
{
    case Draft = 'draft';
    case Submit = 'submit';
    case Release = 'release';
}
