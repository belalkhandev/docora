<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Doctors\Support\NotificationSettings;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Support\SmsNumbers;

final readonly class PatientNotifier
{
    public function __construct(private SmsService $sms) {}

    /**
     * Tell the patient their prescription is complete and where to read it.
     */
    public function ready(Prescription $prescription): void
    {
        $phone = SmsNumbers::normalize((string) $prescription->patient?->phone);
        $doctor = $prescription->doctor;

        if ($phone === null || $doctor === null || ! NotificationSettings::from($doctor->notification_settings)->prescriptionSms) {
            return;
        }

        $this->sms->queue(
            $phone,
            SmsKind::Prescription,
            __('prescriptions::messages.sms_ready', ['number' => $prescription->number, 'doctor' => $doctor->fullName(), 'url' => route('portal.login')]),
            $prescription->appointment_id,
            $doctor->id,
        );
    }
}
