<?php

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Mail\AppointmentMail;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\NotificationSettings;
use App\Modules\Locale\Services\LocaleService;
use App\Modules\Notifications\Enums\PushKind;
use App\Modules\Notifications\Services\PushSender;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsAccounts;
use App\Modules\Sms\Services\SmsService;
use App\Modules\Sms\Services\SmsTemplateService;
use App\Modules\Sms\Support\SmsOwner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

final readonly class AppointmentNotifier
{
    public function __construct(private SmsService $sms, private BookingCalendar $calendar, private SmsTemplateService $templates, private SmsAccounts $accounts, private PushSender $push, private LocaleService $locales) {}

    public function notify(SmsKind $kind, Appointment $appointment): void
    {
        $this->push($kind, $appointment);
        $this->locales->forMessage(fn () => $this->write($kind, $appointment));
    }

    public function remind(Appointment $appointment, Doctor $doctor, Chamber $chamber, SmsOwner $owner): bool
    {
        $body = $this->locales->forMessage(fn (): string => $this->smsBody(SmsKind::Reminder, $appointment, $doctor, $chamber, $owner));

        return $this->sms->queue($appointment->patient_phone, SmsKind::Reminder, $body, $appointment->id, $owner)->status !== 'blocked';
    }

    /** Costs nothing, so it does not depend on which SMS the doctor pays for. */
    public function push(SmsKind $kind, Appointment $appointment): void
    {
        $push = PushKind::forPatient($kind);

        // Someone who just booked in the app sees the answer there.
        if ($push === null || ($appointment->wasRecentlyCreated && $appointment->source === 'app')) {
            return;
        }

        $this->push->toPatient($appointment->patient_phone, $push, $appointment->id);
    }

    private function write(SmsKind $kind, Appointment $appointment): void
    {
        $doctor = Doctor::query()->findOrFail($appointment->doctor_id, ['id', 'slug', 'title', 'first_name', 'last_name', 'currency', 'status', 'accepts_appointments', 'notification_settings']);
        $chamber = Chamber::query()->with('area.city')->findOrFail($appointment->chamber_id);
        $settings = NotificationSettings::from($doctor->notification_settings);
        $owner = $this->accounts->for($doctor->id, $chamber->id);

        if ($this->accounts->settings($owner)->sends($kind)) {
            $this->sms->queue($appointment->patient_phone, $kind, $this->smsBody($kind, $appointment, $doctor, $chamber, $owner), $appointment->id, $owner);
        }

        if ($settings->appointmentEmail && $appointment->patient_email) {
            Mail::to($appointment->patient_email)->queue(new AppointmentMail($kind->value, $this->mailData($kind, $appointment, $doctor, $chamber), app()->getLocale()));
        }
    }

    private function smsBody(SmsKind $kind, Appointment $appointment, Doctor $doctor, Chamber $chamber, SmsOwner $owner): string
    {
        $time = $appointment->expected_time
            ? __('appointments::sms.time', ['time' => substr($appointment->expected_time, 0, 5)])
            : '';

        $date = CarbonImmutable::parse($appointment->date)->locale(app()->getLocale())->isoFormat('ddd, D MMM');

        $default = __('appointments::sms.'.$kind->value, [
            'doctor' => $doctor->fullName(),
            'place' => $chamber->name,
            'date' => $date,
            'serial' => $appointment->serialLabel(),
            'time' => $time,
            'ref' => $appointment->reference,
            'track' => $this->trackUrl($appointment),
        ]);

        return $this->templates->render($owner, $kind, [
            'patient' => $appointment->patient_name,
            'doctor' => $doctor->fullName(),
            'chamber' => $chamber->name,
            'date' => $date,
            'serial' => $appointment->serialLabel() ?? '',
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
            'serial' => $this->serialText($appointment->serialLabel()),
            'time' => $appointment->expected_time ? ui_time($appointment->expected_time) : null,
            'line' => $this->serialLine($appointment->serialLabel(), $appointment->expected_time),
            'session' => $this->sessionLabel($chamber, $date->toDateString(), (int) ($appointment->session ?? 0)),
            'chamber' => $chamber->name,
            'address' => implode(', ', array_filter([$chamber->address, $area?->name, $area?->city?->name])),
            'fee' => $chamber->fee === null ? null : ui_currency($chamber->fee, $doctor->currency ?: 'BDT'),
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
            'line' => $this->serialLine($this->previousSerial($appointment), $appointment->getRawOriginal('expected_time')),
        ];
    }

    private function previousSerial(Appointment $appointment): int|string|null
    {
        $serial = $appointment->getRawOriginal('serial');

        return VisitType::from((string) $appointment->getRawOriginal('visit_type', 'new'))->serialLabel($serial === null ? null : (int) $serial);
    }

    private function serialText(int|string|null $serial): ?string
    {
        return $serial === null ? null : preg_replace_callback('/\d+/', fn (array $digits): string => ui_number((int) $digits[0]), (string) $serial);
    }

    private function serialLine(int|string|null $serial, ?string $time): ?string
    {
        if ($serial === null) {
            return null;
        }

        return $time
            ? __('mail.serial_time_line', ['serial' => $this->serialText($serial), 'time' => ui_time($time)])
            : __('mail.serial_line', ['serial' => $this->serialText($serial)]);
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
