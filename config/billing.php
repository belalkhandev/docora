<?php

declare(strict_types=1);

return [
    'profile_fee' => 2000,
    'appointments_monthly' => 500,
    'prescriptions_monthly' => 1000,
    'max_months' => 12,
    'methods' => ['bkash', 'nagad', 'bank'],
    'payment_note' => env('BILLING_PAYMENT_NOTE', "Send the total to Docora by bKash, Nagad or bank transfer, then enter the transaction ID below.\nbKash/Nagad (personal): 01XXXXXXXXX"),
    'profile_requirements' => [
        'specialty_id' => 'Specialty',
        'degrees' => 'Degrees',
        'registration_number' => 'BMDC registration number',
        'phone' => 'Phone number',
        'bio' => 'About you',
        'profile_photo_url' => 'Profile photo',
        'chambers' => 'At least one chamber',
    ],
];
