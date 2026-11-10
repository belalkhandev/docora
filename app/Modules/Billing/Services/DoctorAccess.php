<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\InvoiceStatus;
use App\Modules\Billing\Enums\Stage;
use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;

final class DoctorAccess
{
    /** @return array<string, string> */
    public function gaps(Doctor $doctor): array
    {
        $gaps = [];

        foreach (config('billing.profile_requirements') as $key => $label) {
            $missing = $key === 'chambers'
                ? ! $doctor->chambers()->exists()
                : trim((string) $doctor->getAttribute($key)) === '';

            if ($missing) {
                $gaps[$key] = $label;
            }
        }

        return $gaps;
    }

    public function stage(Doctor $doctor): Stage
    {
        if ($doctor->status === DoctorStatus::Suspended) {
            return Stage::Suspended;
        }

        if ($doctor->profile_paid_at === null) {
            if ($this->gaps($doctor) !== []) {
                return Stage::Profile;
            }

            return $this->pendingInvoice($doctor) !== null ? Stage::Verifying : Stage::Payment;
        }

        return $doctor->status === DoctorStatus::Published ? Stage::Active : Stage::Review;
    }

    public function has(Doctor $doctor, Feature $feature): bool
    {
        $until = $doctor->getAttribute($feature->column());

        return $this->stage($doctor) === Stage::Active
            && $until !== null
            && $until->copy()->addDays((int) config('billing.grace_days'))->isFuture();
    }

    /** @return array{state: string, until: ?string, active: bool, renewable: bool, daysLeft: ?int, opensOn: ?string, graceEndsOn: ?string} */
    public function featureState(Doctor $doctor, Feature $feature): array
    {
        $until = $doctor->getAttribute($feature->column());
        $now = now();

        if ($until === null) {
            return ['state' => 'none', 'until' => null, 'active' => false, 'renewable' => true, 'daysLeft' => null, 'opensOn' => null, 'graceEndsOn' => null];
        }

        $opensOn = $until->copy()->subDays((int) config('billing.renewal_window_days'));
        $graceEndsOn = $until->copy()->addDays((int) config('billing.grace_days'));
        $usable = $this->has($doctor, $feature);
        $base = ['until' => $until->toIso8601String(), 'active' => $usable, 'opensOn' => $opensOn->toIso8601String(), 'graceEndsOn' => $graceEndsOn->toIso8601String()];

        if ($until->isFuture()) {
            $renewable = $now->greaterThanOrEqualTo($opensOn);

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
            'profilePaid' => $doctor->profile_paid_at !== null,
            'features' => collect(Feature::cases())->mapWithKeys(fn (Feature $feature): array => [
                $feature->value => $this->featureState($doctor, $feature),
            ])->all(),
        ];
    }
}
