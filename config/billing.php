<?php

declare(strict_types=1);

return [
    'profile_fee' => 1000,
    'appointments_monthly' => 500,
    'prescriptions_monthly' => 1000,
    'max_months' => 12,
    'methods' => ['bkash', 'nagad', 'bank'],
    'renewal_window_days' => 7,
    'grace_days' => 7,
    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 30),
    'accounts' => [
        'bkash' => env('BILLING_BKASH_NUMBER', '01XXXXXXXXX'),
        'nagad' => env('BILLING_NAGAD_NUMBER', '01XXXXXXXXX'),
        'bank' => env('BILLING_BANK_ACCOUNT', 'XXXX XXXX XXXX'),
    ],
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
