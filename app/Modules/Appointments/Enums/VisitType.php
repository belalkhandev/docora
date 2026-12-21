<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Enums;

enum VisitType: string
{
    case New = 'new';
    case FollowUp = 'follow_up';
    case Report = 'report';

    /** New visits count 1, 2, 3 on their own; follow-ups and reports share a second count that also starts at 1. */
    public function series(): string
    {
        return $this === self::New ? 'regular' : 'report';
    }

    public function serialLabel(?int $serial): int|string|null
    {
        return $serial === null || $this === self::New ? $serial : "R-{$serial}";
    }
}
