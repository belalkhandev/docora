<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Schemas;

use App\Modules\Hospitals\Data\HospitalData;

final class HospitalSchema
{
    public static function make(HospitalData $hospital): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Hospital',
            'name' => $hospital->name,
            'url' => $hospital->url,
            'description' => $hospital->about,
            'telephone' => $hospital->phone,
            'sameAs' => $hospital->website,
            'foundingDate' => $hospital->established ? (string) $hospital->established : null,
            'numberOfBeds' => $hospital->beds,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $hospital->address,
                'addressLocality' => $hospital->city,
                'addressRegion' => $hospital->area,
                'addressCountry' => 'BD',
            ],
        ], fn (mixed $value): bool => $value !== null);
    }
}
