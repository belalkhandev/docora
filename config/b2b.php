<?php

declare(strict_types=1);

return [
    // How many doctor invitations one organization may send per day, to keep invite SMS from turning into spam.
    'invites_per_day' => (int) env('B2B_INVITES_PER_DAY', 50),

    'invite_days' => 7,

    // Bump when the consent text in organizations::messages.consent changes; stored on each membership.
    'consent_version' => '2026-12-b',
];
