<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsAccounts;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Support\SmsNumbers;

final readonly class PatientNotifier
{
    public function __construct(private SmsService $sms, private SmsAccounts $accounts) {}

    /**
     * Tell the patient their prescription is complete and where to read it.
     */
    public function ready(Prescription $prescription): void
    {
        $phone = SmsNumbers::normalize((string) $prescription->patient?->phone);
        $doctor = $prescription->doctor;

        if ($phone === null || $doctor === null) {
            return;
        }

        $owner = $this->accounts->for($doctor->id, $prescription->chamber_id);

        if (! $this->accounts->settings($owner)->sends(SmsKind::Prescription)) {
            return;
        }

        $this->sms->queue(
            $phone,
            SmsKind::Prescription,
            __('prescriptions::messages.sms_ready', ['number' => $prescription->number, 'doctor' => $doctor->fullName(), 'url' => route('portal.login')]),
            $prescription->appointment_id,
            $owner,
        );
    }
}
