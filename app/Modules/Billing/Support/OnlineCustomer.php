<?php

namespace App\Modules\Billing\Support;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Models\Organization;

/**
 * The customer details EPS insists on, filled in from what the payer already told us.
 */
final readonly class OnlineCustomer
{
    /** @return array{name: string, email: string, phone: string, address: string, city: string} */
    public static function doctor(Doctor $doctor): array
    {
        $doctor->loadMissing(['user', 'chambers.area.city']);
        $chamber = $doctor->chambers->first();

        return self::details($doctor->fullName(), $doctor->user?->email ?: $doctor->email, $doctor->user?->phone ?: $doctor->phone, $chamber?->address, $chamber?->area?->city?->name);
    }

    /** @return array{name: string, email: string, phone: string, address: string, city: string} */
    public static function organization(Organization $organization): array
    {
        $owner = $organization->owner();

        return self::details($organization->name, $organization->email ?: $owner?->email, $organization->phone ?: $owner?->phone, $organization->address, null);
    }

    /** @return array{name: string, email: string, phone: string, address: string, city: string} */
    private static function details(string $name, ?string $email, ?string $phone, ?string $address, ?string $city): array
    {
        return [
            'name' => $name,
            'email' => $email ?: config('docora.site.support_email'),
            'phone' => $phone ?: config('docora.site.support_phone'),
            'address' => $address ?: 'Bangladesh',
            'city' => $city ?: 'Dhaka',
        ];
    }
}
