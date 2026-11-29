<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class FreeTrialService
{
    public function __construct(private DoctorAccess $access) {}

    public function request(int $doctorId): Doctor
    {
        return DB::transaction(function () use ($doctorId): Doctor {
            $doctor = Doctor::query()->whereKey($doctorId)->lockForUpdate()->firstOrFail();

            if (! $this->access->trialEligible($doctor)) {
                throw ValidationException::withMessages(['trial' => 'The free month is not available for your account.']);
            }

            if ($this->access->gaps($doctor) !== []) {
                throw ValidationException::withMessages(['trial' => 'Complete your profile before starting your free month.']);
            }

            $doctor->update(['trial_requested_at' => now(), 'trial_days' => (int) config('billing.trial_days')]);

            if ($doctor->status === DoctorStatus::Published) {
                $this->begin($doctor);
            }

            return $doctor;
        });
    }

    public function startIfPending(Doctor $doctor): void
    {
        DB::transaction(function () use ($doctor): void {
            $locked = Doctor::query()->whereKey($doctor->id)->lockForUpdate()->firstOrFail();

            if ($locked->trial_requested_at === null || $locked->trial_started_at !== null || $locked->status !== DoctorStatus::Published) {
                return;
            }

            $this->begin($locked);
            $doctor->refresh();
        });
    }

    private function begin(Doctor $doctor): void
    {
        $now = now();
        $days = (int) $doctor->trial_days;
        $changes = ['trial_started_at' => $now, 'accepts_appointments' => true];

        foreach (Feature::cases() as $feature) {
            $current = $doctor->getAttribute($feature->column());
            $base = $current !== null && $current->isFuture() ? $current : $now;
            $changes[$feature->column()] = $base->copy()->addDays($days);
        }

        $doctor->update($changes);
    }
}
