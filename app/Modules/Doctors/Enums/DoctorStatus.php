<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Enums;

enum DoctorStatus: string
{
    case Published = 'published';
    case Pending = 'pending';
    case Draft = 'draft';
    case Suspended = 'suspended';
}
