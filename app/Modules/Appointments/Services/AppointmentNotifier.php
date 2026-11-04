<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use Carbon\CarbonImmutable;

final readonly class AppointmentNotifier
{
    public function __construct(private SmsService $sms) {}

    public function notify(SmsKind $kind, Appointment $appointment): void
    {
        $appointment->loadMissing(['chamber:id,name', 'doctor:id,title,first_name,last_name']);

        $time = $appointment->expected_time
            ? __('appointments::sms.time', ['time' => substr($appointment->expected_time, 0, 5)])
            : '';

        $body = __('appointments::sms.'.$kind->value, [
            'doctor' => $appointment->doctor->fullName(),
            'place' => $appointment->chamber->name,
            'date' => CarbonImmutable::parse($appointment->date)->locale(app()->getLocale())->isoFormat('ddd, D MMM'),
            'serial' => $appointment->serial,
            'time' => $time,
            'ref' => $appointment->reference,
        ]);

        $this->sms->queue($appointment->patient_phone, $kind, $body, $appointment->id);
    }
}
