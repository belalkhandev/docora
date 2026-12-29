<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\InvoiceStatus;
use App\Modules\Billing\Enums\Stage;
use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Services\OrganizationDirectory;
use Carbon\CarbonInterface;

final readonly class DoctorAccess
{
    public function __construct(private OrganizationDirectory $organizations) {}

    /**
     * The later of the doctor's own paid-until date and an organization seat's end date. Seats are never copied
     * into the doctor's columns, so leaving an organization drops the access cleanly.
     */
    public function effectiveUntil(Doctor $doctor, Feature $feature): ?CarbonInterface
    {
        return $this->resolve($doctor, $feature)['until'];
    }

    /** Whether the profile fee is settled, by the doctor or by an organization seat that covers it. */
    public function profileCovered(Doctor $doctor): bool
    {
        return $this->profileFeeSettled($doctor) || $this->trialCovers($doctor);
    }

    public function profileFeeSettled(Doctor $doctor): bool
    {
        return $doctor->profile_paid_at !== null || $this->organizations->coversProfileFee($doctor->id) !== null;
    }

    public function trialEnd(Doctor $doctor): ?CarbonInterface
    {
        $started = $doctor->trial_started_at;

        return $started === null ? null : $started->copy()->addDays((int) $doctor->trial_days);
    }

    public function trialStatus(Doctor $doctor): string
    {
        if ($doctor->trial_requested_at === null) {
            return 'none';
        }

        $end = $this->trialEnd($doctor);

        if ($end === null) {
            return 'pending';
        }

        return $end->isFuture() ? 'running' : 'ended';
    }

    public function trialCovers(Doctor $doctor): bool
    {
        $end = $this->trialEnd($doctor);

        return match ($this->trialStatus($doctor)) {
            'pending', 'running' => true,
            'ended' => $end !== null && $end->copy()->addDays((int) config('billing.grace_days'))->isFuture(),
            default => false,
        };
    }

    public function trialEligible(Doctor $doctor): bool
    {
        if ((int) config('billing.trial_days') <= 0 || $doctor->status === DoctorStatus::Suspended) {
            return false;
        }

        if ($doctor->trial_requested_at !== null || $doctor->profile_paid_at !== null || $doctor->appointments_until !== null || $doctor->prescriptions_until !== null) {
            return false;
        }

        $hasInvoice = DoctorInvoice::query()
            ->where('doctor_id', $doctor->id)
            ->whereIn('status', [InvoiceStatus::Paid->value, InvoiceStatus::Pending->value])
            ->exists();

        return ! $hasInvoice && ! $this->hasSeat($doctor);
    }

    public function trial(Doctor $doctor): array
    {
        $status = $this->trialStatus($doctor);
        $end = $this->trialEnd($doctor);

        return [
            'eligible' => $status === 'none' && $this->trialEligible($doctor),
            'days' => $status === 'none' ? max(0, (int) config('billing.trial_days')) : (int) $doctor->trial_days,
            'status' => $status,
            'endsAt' => $end?->toIso8601String(),
            'daysLeft' => $status === 'running' && $end !== null ? (int) ceil(now()->diffInSeconds($end) / 86400) : null,
            'feeOwed' => $status !== 'none' && ! $this->profileFeeSettled($doctor),
        ];
    }

    private function hasSeat(Doctor $doctor): bool
    {
        if ($this->organizations->coversProfileFee($doctor->id) !== null) {
            return true;
        }

        $seat = $this->organizations->seatFor($doctor->id, Feature::Appointments);

        return $seat !== null && $seat['until']->addDays((int) config('billing.grace_days'))->isFuture();
    }

    /** @return array<string, string> */
    public function gaps(Doctor $doctor): array
    {
        $gaps = [];

        foreach (config('billing.profile_requirements') as $key => $label) {
            $missing = in_array($key, ['chambers', 'specialties'], true)
                ? ! $doctor->{$key}()->exists()
                : trim((string) $doctor->getAttribute($key)) === '';

            if ($missing) {
                $gaps[$key] = $label;
            }
        }

        if ($doctor->chambers()->where(fn ($query) => $query->whereNull('fee')->orWhereNotNull('hours_note'))->exists()) {
            $gaps['chamber_details'] = 'Fee and visiting hours of every chamber';
        }

        return $gaps;
    }

    public function stage(Doctor $doctor): Stage
    {
        if ($doctor->status === DoctorStatus::Suspended) {
            return Stage::Suspended;
        }

        if (! $this->profileCovered($doctor)) {
            if ($this->gaps($doctor) !== []) {
                return Stage::Profile;
            }

            return $this->pendingInvoice($doctor) !== null ? Stage::Verifying : Stage::Payment;
        }

        return $doctor->status === DoctorStatus::Published ? Stage::Active : Stage::Review;
    }

    public function has(Doctor $doctor, Feature $feature): bool
    {
        $until = $this->effectiveUntil($doctor, $feature);

        return $this->stage($doctor) === Stage::Active
            && $until !== null
            && $until->copy()->addDays((int) config('billing.grace_days'))->isFuture();
    }

    /**
     * paidBy is null when the doctor pays, or the organization's name when a seat gives the later date.
     *
     * @return array{state: string, until: ?string, active: bool, renewable: bool, daysLeft: ?int, opensOn: ?string, graceEndsOn: ?string, paidBy: ?string}
     */
    public function featureState(Doctor $doctor, Feature $feature): array
    {
        ['until' => $until, 'paidBy' => $paidBy] = $this->resolve($doctor, $feature);
        $now = now();

        if ($until === null) {
            return ['state' => 'none', 'until' => null, 'active' => false, 'renewable' => true, 'daysLeft' => null, 'opensOn' => null, 'graceEndsOn' => null, 'paidBy' => null];
        }

        $opensOn = $until->copy()->subDays((int) config('billing.renewal_window_days'));
        $graceEndsOn = $until->copy()->addDays((int) config('billing.grace_days'));
        $usable = $this->has($doctor, $feature);
        $base = ['until' => $until->toIso8601String(), 'active' => $usable, 'opensOn' => $opensOn->toIso8601String(), 'graceEndsOn' => $graceEndsOn->toIso8601String(), 'paidBy' => $paidBy];

        if ($until->isFuture()) {
            // A doctor on an organization seat may still pay for themselves at any time.
            $renewable = $paidBy !== null || $now->greaterThanOrEqualTo($opensOn);

            return [...$base, 'state' => $renewable ? 'ending' : 'active', 'renewable' => $renewable, 'daysLeft' => (int) ceil($now->diffInSeconds($until) / 86400)];
        }

        return [...$base, 'state' => $graceEndsOn->isFuture() ? 'grace' : 'locked', 'renewable' => true, 'daysLeft' => null];
    }

    public function pendingInvoice(Doctor $doctor): ?DoctorInvoice
    {
        return DoctorInvoice::query()
            ->where('doctor_id', $doctor->id)
            ->where('status', InvoiceStatus::Pending->value)
            ->latest('id')
            ->first();
    }

    public function summary(Doctor $doctor): array
    {
        $stage = $this->stage($doctor);

        return [
            'stage' => $stage->value,
            'profilePaid' => $this->profileCovered($doctor),
            'trial' => $this->trial($doctor),
            'features' => collect(Feature::cases())->mapWithKeys(fn (Feature $feature): array => [
                $feature->value => $this->featureState($doctor, $feature),
            ])->all(),
        ];
    }

    /** @return array{until: ?CarbonInterface, paidBy: ?string} */
    private function resolve(Doctor $doctor, Feature $feature): array
    {
        $own = $doctor->getAttribute($feature->column());

        $seat = $this->organizations->seatFor($doctor->id, $feature);

        if ($seat !== null && ($own === null || $seat['until']->greaterThan($own))) {
            return ['until' => $seat['until'], 'paidBy' => $seat['organization']];
        }

        return ['until' => $own, 'paidBy' => null];
    }
}
