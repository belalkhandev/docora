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

        return $this->stage($doctor) === Stage::Active && $until !== null && $until->isFuture();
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
                $feature->value => [
                    'active' => $this->has($doctor, $feature),
                    'until' => $doctor->getAttribute($feature->column())?->toIso8601String(),
                ],
            ])->all(),
        ];
    }
}
