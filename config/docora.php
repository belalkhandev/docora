<?php

return [
    'locales' => [
        'bn' => ['name' => 'বাংলা', 'short' => 'বাং', 'og' => 'bn_BD'],
        'en' => ['name' => 'English', 'short' => 'EN', 'og' => 'en_US'],
    ],

    'admin_login_minutes' => (int) env('ADMIN_SESSION_LIFETIME', 1440),

    'default_locale' => 'en',

    'message_locale' => 'bn',

    // Language of the base database columns; other locales read the translations tables.
    'base_locale' => 'en',

    'specialty_packs' => [
        'gynecology' => ['gynecology'],
    ],

    'site' => [
        'name' => 'Docora',
        'tagline' => 'Find trusted doctors near you',
        'description' => 'Find trusted doctors near you, check chamber schedules and book appointments online.',
        'support_email' => 'support@docora.com.bd',
        'support_phone' => '01821112886',
        'address' => 'Sirajganj Sadar, Sirajganj',
    ],

    // Header "Services" menu: a hospital department to filter by, or null for an information page.
    'services' => [
        'icu' => ['department' => 'Critical Care', 'icon' => 'heart-pulse'],
        'ambulance' => ['department' => null, 'icon' => 'ambulance'],
        'mri' => ['department' => 'Radiology', 'icon' => 'scan-line'],
        'blood' => ['department' => null, 'icon' => 'droplet'],
    ],

    'currency' => 'BDT',

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'url' => env('SMS_URL'),
        'key' => env('SMS_KEY'),
        'sender' => env('SMS_SENDER', 'Docora'),
        'non_masking_sender' => env('SMS_NON_MASKING_SENDER'),
        'bulksmsbd' => [
            'key' => env('BULKSMSBD_KEY'),
            'sender' => env('BULKSMSBD_SENDER'),
        ],
    ],

    'otp' => [
        'daily_per_phone' => (int) env('OTP_DAILY_PER_PHONE', 8),
        'daily_per_ip' => (int) env('OTP_DAILY_PER_IP', 60),
        // App store reviewers cannot receive an SMS here. This one number signs in as a patient with this fixed code.
        'review_phone' => env('OTP_REVIEW_PHONE'),
        'review_code' => env('OTP_REVIEW_CODE'),
    ],

    // Push notifications of the app. Off while this is empty.
    'push' => [
        'project' => env('FCM_PROJECT'),
    ],

    'booking' => [
        'otp_required' => (bool) env('BOOKING_OTP_REQUIRED', false),
        'daily_per_phone' => (int) env('BOOKING_DAILY_PER_PHONE', 3),
        'daily_per_ip' => (int) env('BOOKING_DAILY_PER_IP', 30),
    ],

    'ai' => [
        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com'),
            'text_model' => env('GEMINI_TEXT_MODEL', 'gemini-2.5-flash'),
            'live_model' => env('GEMINI_LIVE_MODEL', 'gemini-3.1-flash-live-preview'),
        ],
        'key' => env('ANTHROPIC_API_KEY'),
        'url' => env('ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
    ],

    'join' => [
        'videos' => [
            'hero' => env('JOIN_VIDEO_HERO'),
            'prescription' => env('JOIN_VIDEO_PRESCRIPTION'),
        ],
    ],
];
