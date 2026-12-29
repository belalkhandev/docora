<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\NotificationSettings;
use App\Modules\Locale\Services\LocaleService;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Mail\FollowUpReminderMail;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsAccounts;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Services\SmsTemplateService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

final readonly class FollowUpReminderService
{
    public function __construct(private SmsService $sms, private SmsTemplateService $templates, private SmsAccounts $accounts, private LocaleService $locales) {}

    public function sendDue(?CarbonImmutable $today = null): int
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $sent = 0;

        Prescription::query()
            ->where('status', RxStatus::Finalized->value)
            ->whereNull('follow_up_reminded_at')
            ->whereBetween('follow_up_date', [$today->toDateString(), $today->addDays(NotificationSettings::MAX_DAYS_BEFORE)->toDateString()])
            ->with([
                'doctor:id,slug,title,first_name,last_name,status,accepts_appointments,notification_settings',
                'patient:id,name,phone',
                'appointment:id,patient_email',
                'followUpAdvices.advice',
            ])
            ->chunkById(200, function ($prescriptions) use ($today, &$sent): void {
                foreach ($prescriptions as $prescription) {
                    $sent += $this->locales->forMessage(fn (): bool => $this->remind($prescription, $today)) ? 1 : 0;
                }
            });

        return $sent;
    }

    private function remind(Prescription $prescription, CarbonImmutable $today): bool
    {
        $doctor = $prescription->doctor;
        $patient = $prescription->patient;

        if ($doctor === null || $patient === null) {
            return false;
        }

        $settings = NotificationSettings::from($doctor->notification_settings);
        $date = CarbonImmutable::parse($prescription->follow_up_date)->startOfDay();
        $days = (int) $today->diffInDays($date);
        $owner = $this->accounts->for($doctor->id, $prescription->chamber_id);
        $account = $this->accounts->settings($owner);
        $sendSms = $days <= $account->followUpDaysBefore && $account->sends(SmsKind::FollowUp);
        $sendEmail = $days <= $settings->followUpDaysBefore && $settings->followUpEmail;

        if (! $sendSms && ! $sendEmail) {
            return false;
        }

        $bookUrl = $this->bookUrl($doctor);
        $email = $prescription->appointment?->patient_email;
        $delivered = false;

        if ($sendSms && $patient->phone) {
            $short = $date->locale(app()->getLocale())->isoFormat('ddd, D MMM');
            $default = __($bookUrl ? 'mail.follow_up.sms_link' : 'mail.follow_up.sms', ['doctor' => $doctor->fullName(), 'date' => $short, 'url' => $bookUrl]);
            $body = $this->templates->render($owner, SmsKind::FollowUp, [
                'patient' => $patient->name,
                'doctor' => $doctor->fullName(),
                'date' => $short,
                'link' => (string) $bookUrl,
            ], $default);

            $delivered = $this->sms->queue($patient->phone, SmsKind::FollowUp, $body, $prescription->appointment_id, $owner)->status !== 'blocked';
        }

        if ($sendEmail && $email) {
            Mail::to($email)->queue(new FollowUpReminderMail([
                'doctor' => $doctor->fullName(),
                'patient' => $patient->name,
                'date' => $date->locale(app()->getLocale())->isoFormat('dddd, D MMMM YYYY'),
                'last_visit' => CarbonImmutable::parse($prescription->date)->locale(app()->getLocale())->isoFormat('dddd, D MMMM YYYY'),
                'note' => $prescription->followUpAdvices->map(fn ($row): string => $row->advice->label())->implode(', ') ?: null,
                'days' => $days,
                'days_label' => ui_number($days),
                'book_url' => $bookUrl,
            ], app()->getLocale()));
            $delivered = true;
        }

        if ($delivered) {
            Prescription::query()->whereKey($prescription->id)->toBase()->update(['follow_up_reminded_at' => now()]);
        }

        return $delivered;
    }

    private function bookUrl(Doctor $doctor): ?string
    {
        return $doctor->status === DoctorStatus::Published && $doctor->accepts_appointments
            ? locale_route('doctors.book', ['doctor' => $doctor->slug])
            : null;
    }
}
