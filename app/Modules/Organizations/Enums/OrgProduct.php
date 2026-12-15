<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Enums;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\Product;

enum OrgProduct: string
{
    case SeatAppointments = 'seat_appointments';
    case SeatPrescriptions = 'seat_prescriptions';
    case ProfileFeeCover = 'profile_fee_cover';

    public static function forFeature(Feature $feature): self
    {
        return $feature === Feature::Prescriptions ? self::SeatPrescriptions : self::SeatAppointments;
    }

    public function label(): string
    {
        return match ($this) {
            self::SeatAppointments => 'Appointments seat',
            self::SeatPrescriptions => 'Prescriptions + Appointments seat',
            self::ProfileFeeCover => 'Profile fee cover',
        };
    }

    /** The doctor product whose running billing campaigns also discount this one. */
    public function campaignProduct(): Product
    {
        return match ($this) {
            self::SeatAppointments => Product::Appointments,
            self::SeatPrescriptions => Product::Prescriptions,
            self::ProfileFeeCover => Product::Profile,
        };
    }

    public function fallbackPrice(): float
    {
        return (float) match ($this) {
            self::SeatAppointments => config('billing.appointments_monthly'),
            self::SeatPrescriptions => config('billing.prescriptions_monthly'),
            self::ProfileFeeCover => config('billing.profile_fee'),
        };
    }
}
