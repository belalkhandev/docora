<?php

namespace App\Modules\Notifications\Enums;

use App\Modules\Sms\Enums\SmsKind;

/** What a push notification is about. The app has the words for each. */
enum PushKind: string
{
    case NewAppointment = 'new_appointment';
    case Confirmed = 'confirmed';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
    case Reminder = 'reminder';

    /** Null for a message the patient does not need as a push. */
    public static function forPatient(SmsKind $kind): ?self
    {
        return match ($kind) {
            SmsKind::Confirmed => self::Confirmed,
            SmsKind::Rescheduled => self::Rescheduled,
            SmsKind::Cancelled => self::Cancelled,
            SmsKind::Reminder => self::Reminder,
            default => null,
        };
    }
}
