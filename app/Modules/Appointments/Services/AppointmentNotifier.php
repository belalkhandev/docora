<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Mail\AppointmentMail;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\NotificationSettings;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Services\SmsTemplateService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

final readonly class AppointmentNotifier
{
    public function __construct(private SmsService $sms, private BookingCalendar $calendar, private SmsTemplateService $templates) {}

    public function notify(SmsKind $kind, Appointment $appointment): void
    {
        $doctor = Doctor::query()->findOrFail($appointment->doctor_id, ['id', 'slug', 'title', 'first_name', 'last_name', 'currency', 'status', 'accepts_appointments', 'notification_settings']);
        $chamber = Chamber::query()->with('area.city')->findOrFail($appointment->chamber_id);
        $settings = NotificationSettings::from($doctor->notification_settings);

        if ($settings->appointmentSms) {
            $this->sms->queue($appointment->patient_phone, $kind, $this->smsBody($kind, $appointment, $doctor, $chamber), $appointment->id, $doctor->id);
        }

        if ($settings->appointmentEmail && $appointment->patient_email) {
            Mail::to($appointment->patient_email)->queue(new AppointmentMail($kind->value, $this->mailData($kind, $appointment, $doctor, $chamber), app()->getLocale()));
        }
    }

    public function remind(Appointment $appointment, Doctor $doctor, Chamber $chamber): bool
    {
        return $this->sms->queue($appointment->patient_phone, SmsKind::Reminder, $this->smsBody(SmsKind::Reminder, $appointment, $doctor, $chamber), $appointment->id, $doctor->id)->status !== 'blocked';
    }

    private function smsBody(SmsKind $kind, Appointment $appointment, Doctor $doctor, Chamber $chamber): string
    {
        $time = $appointment->expected_time
            ? __('appointments::sms.time', ['time' => substr($appointment->expected_time, 0, 5)])
            : '';

        $date = CarbonImmutable::parse($appointment->date)->locale(app()->getLocale())->isoFormat('ddd, D MMM');

        $default = __('appointments::sms.'.$kind->value, [
            'doctor' => $doctor->fullName(),
            'place' => $chamber->name,
            'date' => $date,
            'serial' => $appointment->serial,
            'time' => $time,
            'ref' => $appointment->reference,
            'track' => $this->trackUrl($appointment),
        ]);

        return $this->templates->render($doctor->id, $kind, [
            'patient' => $appointment->patient_name,
            'doctor' => $doctor->fullName(),
            'chamber' => $chamber->name,
            'date' => $date,
            'serial' => $appointment->serial ?? '',
            'time' => $appointment->expected_time ? substr($appointment->expected_time, 0, 5) : '',
            'ref' => $appointment->reference,
            'track' => $this->trackUrl($appointment),
        ], $default);
    }

    private function trackUrl(Appointment $appointment): string
    {
        return route('queue.patient', $appointment->reference);
    }

    private function mailData(SmsKind $kind, Appointment $appointment, Doctor $doctor, Chamber $chamber): array
    {
        $date = CarbonImmutable::parse($appointment->date)->locale(app()->getLocale());
        $public = $doctor->status === DoctorStatus::Published;
        $area = $chamber->area;

        return [
            'reference' => $appointment->reference,
            'patient' => $appointment->patient_name,
            'doctor' => $doctor->fullName(),
            'date' => $date->isoFormat('dddd, D MMMM YYYY'),
            'short_date' => $date->isoFormat('ddd, D MMMM'),
            'serial' => $appointment->serial === null ? null : ui_number($appointment->serial),
            'time' => $appointment->expected_time ? ui_time($appointment->expected_time) : null,
            'line' => $this->serialLine($appointment->serial, $appointment->expected_time),
            'session' => $this->sessionLabel($chamber, $date->toDateString(), (int) ($appointment->session ?? 0)),
            'chamber' => $chamber->name,
            'address' => implode(', ', array_filter([$chamber->address, $area?->name, $area?->city?->name])),
            'fee' => ui_currency($chamber->fee, $doctor->currency ?: 'BDT'),
            'phone' => $chamber->phone,
            'profile_url' => locale_route('doctors.show', ['doctor' => $doctor->slug]),
            'book_url' => $public && $doctor->accepts_appointments ? locale_route('doctors.book', ['doctor' => $doctor->slug]) : null,
            'previous' => $kind === SmsKind::Rescheduled ? $this->previous($appointment) : null,
        ];
    }

    private function previous(Appointment $appointment): ?array
    {
        $date = $appointment->getRawOriginal('date');

        if ($date === null) {
            return null;
        }

        return [
            'date' => CarbonImmutable::parse($date)->locale(app()->getLocale())->isoFormat('ddd, D MMMM'),
            'line' => $this->serialLine($appointment->getRawOriginal('serial'), $appointment->getRawOriginal('expected_time')),
        ];
    }

    private function serialLine(mixed $serial, ?string $time): ?string
    {
        if ($serial === null) {
            return null;
        }

        return $time
            ? __('mail.serial_time_line', ['serial' => ui_number((int) $serial), 'time' => ui_time($time)])
            : __('mail.serial_line', ['serial' => ui_number((int) $serial)]);
    }

    private function sessionLabel(Chamber $chamber, string $date, int $index): ?string
    {
        $session = $this->calendar->sessions($chamber, $date)[$index] ?? null;

        if ($session === null) {
            return null;
        }

        $hour = (int) substr($session['opens_at'], 0, 2);
        $period = $hour < 12 ? 'morning' : ($hour < 17 ? 'afternoon' : 'evening');

        return __('mail.session', [
            'name' => __("mail.periods.{$period}"),
            'from' => ui_time($session['opens_at']),
            'to' => ui_time($session['closes_at']),
        ]);
    }
}
