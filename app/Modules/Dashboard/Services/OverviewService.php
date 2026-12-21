<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Modules\Appointments\Data\AppointmentData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Reviews\Services\ReviewService;
use App\Modules\Sms\Services\SmsRates;
use App\Modules\Sms\Services\SmsWalletService;
use Carbon\CarbonImmutable;

final readonly class OverviewService
{
    private const int LOW_SMS_MESSAGES = 20;

    private const int TREND_DAYS = 30;

    private const int SCHEDULE_DAYS = 14;

    private const array AGE_BANDS = [
        ['label' => '0–12', 'min' => 0, 'max' => 12],
        ['label' => '13–19', 'min' => 13, 'max' => 19],
        ['label' => '20–34', 'min' => 20, 'max' => 34],
        ['label' => '35–49', 'min' => 35, 'max' => 49],
        ['label' => '50–64', 'min' => 50, 'max' => 64],
        ['label' => '65+', 'min' => 65, 'max' => 200],
    ];

    public function __construct(
        private DoctorAccess $access,
        private SmsWalletService $wallets,
        private ManagedChambers $managedChambers,
        private SmsRates $rates,
        private ReviewService $reviews,
    ) {}

    public function build(DoctorScope $scope, Doctor $doctor): array
    {
        $canPrescriptions = $this->access->has($doctor, Feature::Prescriptions);
        $review = $this->reviews->summary($scope->doctorId);

        return [
            'access' => ['appointments' => $this->access->has($doctor, Feature::Appointments), 'prescriptions' => $canPrescriptions],
            'metrics' => [
                ...$this->appointmentMetrics($scope),
                'patients' => $canPrescriptions ? $this->patientMetric($scope) : null,
                'prescriptions' => $canPrescriptions ? $this->prescriptionMetric($scope) : null,
                'rating' => $review['average'],
                'reviews' => $review['count'],
            ],
            'alerts' => $this->alerts($scope, $doctor),
            'trend' => $this->trend($scope),
            'demographics' => $this->demographics($scope),
            'schedule' => $this->schedule($scope),
            'requests' => $this->requests($scope),
        ];
    }

    private function appointmentMetrics(DoctorScope $scope): array
    {
        $now = CarbonImmutable::now();
        $today = $now->toDateString();
        $yesterday = $now->subDay()->toDateString();
        $month = $now->startOfMonth();
        $previous = $month->subMonth();

        $row = ScopedAppointments::for($scope)
            ->toBase()
            ->selectRaw("COALESCE(SUM(CASE WHEN date = ? AND status <> 'cancelled' THEN 1 ELSE 0 END), 0) AS today", [$today])
            ->selectRaw("COALESCE(SUM(CASE WHEN date = ? AND status <> 'cancelled' THEN 1 ELSE 0 END), 0) AS yesterday", [$yesterday])
            ->selectRaw("COALESCE(SUM(CASE WHEN date >= ? AND date < ? AND status <> 'cancelled' THEN 1 ELSE 0 END), 0) AS month_booked", [$month->toDateString(), $month->addMonth()->toDateString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN date >= ? AND date < ? AND status <> 'cancelled' THEN 1 ELSE 0 END), 0) AS previous_booked", [$previous->toDateString(), $month->toDateString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN date >= ? AND date < ? AND status = 'cancelled' THEN 1 ELSE 0 END), 0) AS month_cancelled", [$month->toDateString(), $month->addMonth()->toDateString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN date >= ? AND date < ? AND status = 'cancelled' THEN 1 ELSE 0 END), 0) AS previous_cancelled", [$previous->toDateString(), $month->toDateString()])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS new_week', [$now->subDays(7)->toDateTimeString()])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END), 0) AS new_previous', [$now->subDays(14)->toDateTimeString(), $now->subDays(7)->toDateTimeString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN date > ? AND status <> 'cancelled' THEN 1 ELSE 0 END), 0) AS upcoming", [$today])
            ->first();

        return [
            'today' => $this->metric((int) $row->today, (int) $row->yesterday),
            'booked' => $this->metric((int) $row->month_booked, (int) $row->previous_booked),
            'cancelled' => $this->metric((int) $row->month_cancelled, (int) $row->previous_cancelled),
            'newBookings' => $this->metric((int) $row->new_week, (int) $row->new_previous),
            'upcoming' => $this->metric((int) $row->upcoming, 0),
        ];
    }

    private function patientMetric(DoctorScope $scope): array
    {
        $month = CarbonImmutable::now()->startOfMonth();
        $query = fn () => DoctorPatient::query()->where('doctor_id', $scope->doctorId);

        return $this->metric(
            $query()->count(),
            $query()->where('created_at', '<', $month)->count(),
            $query()->where('created_at', '>=', $month)->count(),
        );
    }

    private function prescriptionMetric(DoctorScope $scope): array
    {
        $month = CarbonImmutable::now()->startOfMonth();
        $query = fn () => Prescription::query()->where('doctor_id', $scope->doctorId)->where('status', RxStatus::Finalized->value);

        return $this->metric(
            $query()->where('finalized_at', '>=', $month)->count(),
            $query()->where('finalized_at', '>=', $month->subMonth())->where('finalized_at', '<', $month)->count(),
        );
    }

    private function metric(int $value, int $previous, ?int $change = null): array
    {
        $baseline = $change === null ? $previous : $value - $change;
        $diff = $change ?? $value - $previous;

        return ['value' => $value, 'delta' => $baseline > 0 ? round($diff / $baseline * 100, 1) : null];
    }

    private function demographics(DoctorScope $scope): array
    {
        $people = [];
        $today = CarbonImmutable::now();

        $add = function (?string $name, ?string $phone, ?string $gender, ?int $years) use (&$people): void {
            $key = mb_strtolower(trim((string) $name)).'|'.trim((string) $phone);

            if (isset($people[$key])) {
                return;
            }

            $people[$key] = [
                'gender' => in_array($gender, ['male', 'female'], true) ? $gender : 'other',
                'years' => $years,
            ];
        };

        Patient::query()->whereHas('links', fn ($link) => $link->where('doctor_id', $scope->doctorId))
            ->get(['name', 'phone', 'gender', 'age', 'date_of_birth'])
            ->each(function (Patient $patient) use ($add, $today): void {
                $years = $patient->date_of_birth !== null
                    ? (int) $patient->date_of_birth->diffInYears($today)
                    : (preg_match('/(\d+)\s*y/', (string) $patient->age, $match) === 1 ? (int) $match[1] : (preg_match('/\d+\s*[md]/', (string) $patient->age) === 1 ? 0 : null));

                $add($patient->name, $patient->phone, $patient->gender, $years);
            });

        ScopedAppointments::for($scope)
            ->where('status', '<>', AppointmentStatus::Cancelled->value)
            ->get(['patient_name', 'patient_phone', 'patient_gender', 'patient_age', 'patient_dob'])
            ->each(function ($appointment) use ($add, $today): void {
                $years = $appointment->patient_dob !== null ? (int) $appointment->patient_dob->diffInYears($today) : (int) $appointment->patient_age;

                $add($appointment->patient_name, $appointment->patient_phone, $appointment->patient_gender, $years);
            });

        $gender = ['male' => 0, 'female' => 0, 'other' => 0];
        $ages = array_map(fn (array $band): array => ['label' => $band['label'], 'male' => 0, 'female' => 0, 'other' => 0], self::AGE_BANDS);

        foreach ($people as $person) {
            $gender[$person['gender']]++;

            if ($person['years'] === null) {
                continue;
            }

            foreach (self::AGE_BANDS as $index => $band) {
                if ($person['years'] >= $band['min'] && $person['years'] <= $band['max']) {
                    $ages[$index][$person['gender']]++;

                    break;
                }
            }
        }

        return ['total' => count($people), 'gender' => $gender, 'ages' => $ages];
    }

    private function trend(DoctorScope $scope): array
    {
        $today = CarbonImmutable::now()->startOfDay();
        $from = $today->subDays(self::TREND_DAYS - 1);

        $rows = ScopedAppointments::for($scope)
            ->whereBetween('date', [$from->toDateString(), $today->toDateString()])
            ->where('status', '<>', AppointmentStatus::Cancelled->value)
            ->toBase()
            ->selectRaw('date, COUNT(*) AS total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $counts = [];

        foreach ($rows as $date => $total) {
            $counts[substr((string) $date, 0, 10)] = (int) $total;
        }

        return collect(range(0, self::TREND_DAYS - 1))
            ->map(fn (int $offset): array => ['date' => $from->addDays($offset)->toDateString(), 'total' => $counts[$from->addDays($offset)->toDateString()] ?? 0])
            ->all();
    }

    private function schedule(DoctorScope $scope): array
    {
        $today = CarbonImmutable::now()->startOfDay();

        return ScopedAppointments::for($scope)
            ->with('chamber:id,name')
            ->whereBetween('date', [$today->toDateString(), $today->addDays(self::SCHEDULE_DAYS - 1)->toDateString()])
            ->where('status', '<>', AppointmentStatus::Cancelled->value)
            ->orderBy('date')->orderByRaw('serial IS NULL')->orderBy('serial_series')->orderBy('serial')->orderBy('id')
            ->limit(300)
            ->get()
            ->map(AppointmentData::fromModel(...))
            ->all();
    }

    private function requests(DoctorScope $scope): array
    {
        return ScopedAppointments::for($scope)
            ->with('chamber:id,name')
            ->where('status', AppointmentStatus::Pending->value)
            ->where('date', '>=', CarbonImmutable::now()->toDateString())
            ->orderBy('date')->orderBy('id')
            ->limit(5)
            ->get()
            ->map(AppointmentData::fromModel(...))
            ->all();
    }

    private function alerts(DoctorScope $scope, Doctor $doctor): array
    {
        $alerts = [];
        $trial = $this->access->trial($doctor);

        if ($trial['feeOwed'] && $trial['status'] !== 'pending') {
            $left = $trial['daysLeft'];

            if ($trial['status'] === 'ended') {
                $alerts[] = ['kind' => 'subscription', 'tone' => 'danger', 'message' => 'Your free month has ended. Pay to keep your profile and tools.', 'href' => '/dashboard/billing', 'action' => 'Pay now'];
            } elseif ($left !== null && $left <= (int) config('billing.renewal_window_days')) {
                $alerts[] = ['kind' => 'subscription', 'tone' => 'warning', 'message' => "Your free month ends in {$left} ".($left === 1 ? 'day' : 'days').'. Pay to keep your profile and tools.', 'href' => '/dashboard/billing', 'action' => 'Pay now'];
            }
        }

        foreach ($trial['feeOwed'] ? [] : Feature::cases() as $feature) {
            $state = $this->access->featureState($doctor, $feature);
            $daysLeft = $state['daysLeft'];

            $message = match ($state['state']) {
                'ending' => "{$feature->label()} subscription ends in {$daysLeft} ".($daysLeft === 1 ? 'day' : 'days').'.',
                'grace' => "{$feature->label()} subscription has expired. Renew to keep using it.",
                'locked' => "{$feature->label()} is locked. Renew your subscription to unlock it.",
                default => null,
            };

            if ($message !== null) {
                $alerts[] = ['kind' => 'subscription', 'tone' => $state['state'] === 'ending' ? 'warning' : 'danger', 'message' => $message, 'href' => '/dashboard/billing', 'action' => 'Renew'];
            }
        }

        $balance = $this->wallets->balance($scope->doctorId);
        $threshold = $this->rates->rate($this->wallets->type($scope->doctorId)) * self::LOW_SMS_MESSAGES;

        if ($balance < $threshold && $this->managedChambers->managerOf($scope->doctorId) === null) {
            $alerts[] = [
                'kind' => 'sms',
                'tone' => $balance <= 0 ? 'danger' : 'warning',
                'message' => $balance <= 0 ? 'Your SMS balance is empty. Patient notifications will not be sent.' : 'Your SMS balance is running low.',
                'href' => '/dashboard/sms/buy',
                'action' => 'Buy SMS',
            ];
        }

        $inactive = Chamber::query()->where('doctor_id', $scope->doctorId)->where('is_active', false)->count();

        if ($inactive > 0) {
            $alerts[] = ['kind' => 'chamber', 'tone' => 'warning', 'message' => $inactive === 1 ? '1 chamber is inactive and cannot take bookings.' : "{$inactive} chambers are inactive and cannot take bookings.", 'href' => '/dashboard/chambers', 'action' => 'Manage'];
        }

        return $alerts;
    }
}
