<?php

namespace App\Modules\Organizations\Enums;

enum LabResultFlag: string
{
    case Normal = 'normal';
    case Low = 'low';
    case High = 'high';
    case Abnormal = 'abnormal';
}
