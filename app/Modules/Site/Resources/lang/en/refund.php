<?php

return [
    'title' => 'Refund policy',
    'description' => 'When you can get money back for a payment to Docora, how to ask and how long it takes.',
    'updated' => 'Last updated: 24 December 2026',
    'sections' => [
        [
            'title' => 'What this policy covers',
            'text' => [
                'This policy covers payments made to Docora by doctors and organizations: the profile fee, monthly plans, organization seats and SMS credit.',
                'Docora does not charge patients for booking. A consultation fee is paid to the doctor or chamber, so please ask them about a refund of that fee.',
            ],
        ],
        [
            'title' => 'When we refund',
            'list' => [
                'You were charged more than once for the same payment.',
                'You were charged more than the price shown.',
                'You paid, but the plan or credit was not added and we could not fix it.',
                'You paid the profile fee and we could not approve your profile. We refund the payment in full.',
            ],
        ],
        [
            'title' => 'When we do not refund',
            'list' => [
                'A plan that has started, including unused days or months. You can keep using it until it ends.',
                'The profile fee after your profile has been published.',
                'SMS credit that has been added to your balance.',
                'An account suspended for breaking the law or giving false information.',
            ],
            'text' => ['Plans do not renew by themselves, so you are never charged again unless you pay again.'],
        ],
        [
            'title' => 'How to ask for a refund',
            'text' => ['Contact us within 7 days of the payment and include:'],
            'list' => [
                'Your name and the phone number of your Docora account.',
                'The invoice number or transaction ID, the date and the amount.',
                'What went wrong.',
            ],
        ],
        [
            'title' => 'How long it takes',
            'text' => [
                'We answer within 3 working days. An approved refund is sent to the method you paid with, usually within 7 to 10 working days. Your bank or mobile banking provider may need more time to show it.',
                'When a payment is refunded, the plan or credit it paid for is removed.',
            ],
        ],
        [
            'title' => 'A payment that did not go through',
            'text' => ['If money left your account but your plan did not change, wait a few minutes. We keep checking with EPS and add the plan once the payment is confirmed. If nothing changes within 24 hours, contact us.'],
        ],
    ],
    'contactTitle' => 'Ask for a refund',
    'contactText' => 'Email is best, so you have a record. Never send your card number, PIN, password or a login code.',
];
