<?php

declare(strict_types=1);

namespace App\Modules\Sms\Enums;

enum SmsKind: string
{
    case Received = 'received';
    case Confirmed = 'confirmed';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
    case Reminder = 'reminder';
    case Invitation = 'invitation';
    case Verification = 'verification';
    case FollowUp = 'follow_up';
    case Prescription = 'prescription';
    case Custom = 'custom';
}
