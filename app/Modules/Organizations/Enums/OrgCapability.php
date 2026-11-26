<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Enums;

enum OrgCapability: string
{
    case Medicines = 'medicines';
    case Investigations = 'investigations';
    case Letterhead = 'letterhead';
    case LandingPage = 'landing_page';
    case HospitalLink = 'hospital_link';
    case Chambers = 'chambers';
}
