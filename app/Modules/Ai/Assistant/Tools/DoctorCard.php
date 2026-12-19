<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

use App\Modules\Doctors\Data\DoctorSummaryData;

/**
 * The compact doctor shape shared by the model and the chat UI.
 */
final class DoctorCard
{
    public static function from(DoctorSummaryData $doctor): array
    {
        $accepting = $doctor->accepts_appointments && $doctor->visits !== [];

        return [
            'slug' => $doctor->slug,
            'name' => $doctor->name,
            'specialty' => $doctor->specialtyNames(),
            'degrees' => $doctor->degrees,
            'rating' => $doctor->rating,
            'reviews' => $doctor->reviews_count,
            'experience_years' => $doctor->years_of_experience,
            'fee' => $doctor->min_fee !== null ? ui_currency($doctor->min_fee, $doctor->currency) : null,
            'areas' => array_map(fn ($area): string => "{$area->name}, {$area->city}", $doctor->areas),
            'visiting_hours' => array_map(
                fn (array $visit): string => ucfirst((string) $visit['day']).' '.ui_time($visit['opens_at']).' – '.ui_time($visit['closes_at']),
                array_slice($doctor->visits, 0, 3),
            ),
            'distance_km' => $doctor->distance_km,
            'photo_url' => $doctor->photo_url,
            'profile_url' => $doctor->url,
            'accepting_appointments' => $accepting,
            'booking_url' => $accepting ? locale_route('doctors.book', ['doctor' => $doctor->slug]) : null,
        ];
    }
}
