<?php

declare(strict_types=1);

return [
    'locales' => [
        'en' => ['name' => 'English', 'og' => 'en_US'],
        'bn' => ['name' => 'বাংলা', 'og' => 'bn_BD'],
    ],

    'default_locale' => 'en',

    'site' => [
        'name' => 'Docora',
        'tagline' => 'Find trusted doctors near you',
        'description' => 'Find trusted doctors near you, check chamber schedules and book appointments online.',
    ],

    'currency' => 'BDT',

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'url' => env('SMS_URL'),
        'key' => env('SMS_KEY'),
        'sender' => env('SMS_SENDER', 'Docora'),
    ],

    'ai' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'url' => env('ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
    ],

    'search' => [
        'fulltext' => (bool) env('SEARCH_FULLTEXT', true),
    ],
];
