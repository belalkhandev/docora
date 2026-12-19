<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Schemas;

use App\Modules\Doctors\Data\DoctorDetailData;

final class PhysicianSchema
{
    public static function make(DoctorDetailData $doctor): array
    {
        $chamber = $doctor->chambers[0] ?? null;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Physician',
            'name' => $doctor->name,
            'url' => $doctor->url,
            'image' => $doctor->photo_url,
            'description' => $doctor->headline,
            'medicalSpecialty' => self::specialty($doctor->specialties),
            'knowsLanguage' => $doctor->languages,
            'priceRange' => $chamber ? "{$doctor->currency} {$chamber->fee}" : null,
            'telephone' => $chamber?->phone,
            'address' => $chamber ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $chamber->address,
                'addressLocality' => $chamber->area?->city,
                'addressRegion' => $chamber->area?->name,
                'addressCountry' => 'BD',
            ] : null,
            'aggregateRating' => $doctor->reviews_count > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => $doctor->rating,
                'reviewCount' => $doctor->reviews_count,
            ] : null,
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    public static function specialty(array $specialties): string|array|null
    {
        $names = array_column($specialties, 'name');

        return count($names) > 1 ? $names : ($names[0] ?? null);
    }
}
