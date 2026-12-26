<?php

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

    /** No longer sent. Kept so that old SMS logs can be read. */
    case Prescription = 'prescription';

    case Custom = 'custom';
}
