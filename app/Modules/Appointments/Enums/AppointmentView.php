<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Enums;

enum AppointmentView: string
{
    case Today = 'today';
    case Upcoming = 'upcoming';
    case Past = 'past';
    case All = 'all';
}
