<?php

declare(strict_types=1);

return [
    'seo' => [
        'title' => 'Join as a doctor, plans and pricing',
        'description' => 'How doctors join Docora and what it costs. A one-time profile fee, monthly plans for appointments and prescriptions, pay as you go SMS and free email.',
    ],
    'nav' => [
        'label' => 'Join as a doctor',
        'pricing' => 'See plans and pricing',
    ],
    'hero' => [
        'eyebrow' => 'For doctors',
        'title' => 'Bring your practice online with Docora',
        'description' => 'Get a public profile patients can find, take appointments for every chamber and write prescriptions on the web or on your desktop. Start with the profile and add the tools you need.',
        'cta' => 'Create your account',
        'secondary' => 'See pricing',
        'facts' => [
            ['value' => ':profile', 'label' => 'One-time profile fee, yours for life'],
            ['value' => ':appointments', 'label' => 'Per month for appointments'],
            ['value' => ':nonMasking', 'label' => 'Per SMS, pay only for what you send'],
        ],
    ],
    'steps' => [
        'eyebrow' => 'How to join',
        'title' => 'Five steps from sign up to your first patient',
        'items' => [
            ['title' => 'Create your account', 'description' => 'Sign up with your name, mobile number and BMDC registration number.'],
            ['title' => 'Verify your contact', 'description' => 'Enter the code we send to your phone and email to confirm the account is yours.'],
            ['title' => 'Complete your profile', 'description' => 'Add your degrees, specialty, experience, photo and each chamber with its visiting hours and fee.'],
            ['title' => 'Get reviewed and published', 'description' => 'Our team checks your details. Once approved, your profile appears in search and on its own page.'],
            ['title' => 'Choose your plan', 'description' => 'Stay with the profile only or add appointments and prescriptions whenever you are ready.'],
        ],
    ],
    'plans' => [
        'eyebrow' => 'Plans and pricing',
        'title' => 'Simple pricing with no hidden charges',
        'description' => 'Every doctor starts with the lifetime profile. The monthly plans add practice tools on top of it.',
        'note' => 'All prices are in Bangladeshi taka. SMS is billed separately from every plan.',
        'featured' => 'Most complete',
        'cta' => 'Get started',
        'items' => [
            [
                'name' => 'Doctor profile',
                'price' => ':profile',
                'period' => 'one time, for life',
                'description' => 'A public profile that patients can find and trust.',
                'features' => [
                    'Verified profile page with your own link',
                    'Listed in search by specialty, area and hospital',
                    'Chamber addresses, visiting hours and fees',
                    'Patient reviews and frequently asked questions',
                ],
                'excluded' => [
                    'Online appointments',
                    'Prescription writing',
                ],
            ],
            [
                'name' => 'Appointments',
                'price' => ':appointments',
                'period' => 'per month',
                'description' => 'Take bookings online and run the serial for every chamber.',
                'features' => [
                    'Online booking from your profile',
                    'Serial numbers and daily patient list',
                    'Session limits, off days and reschedules',
                    'Assistant accounts for your chambers',
                    'SMS and email notices to patients',
                ],
                'excluded' => [
                    'Prescription writing',
                ],
            ],
            [
                'name' => 'Appointments and prescriptions',
                'price' => ':full',
                'period' => 'per month',
                'description' => 'Everything you need from booking to the printed prescription.',
                'features' => [
                    'Everything in the Appointments plan',
                    'Prescription writing with medicine search',
                    'Templates, custom sections and your own print layout',
                    'Desktop app that also works offline',
                    'Patient history and follow-up reminders',
                ],
                'excluded' => [],
            ],
        ],
    ],
    'sms' => [
        'eyebrow' => 'SMS cost',
        'title' => 'Pay as you go SMS',
        'description' => 'There is no monthly SMS package. You top up a balance and pay only for the messages sent to your patients.',
        'rates' => [
            ['name' => 'Non-masking SMS', 'price' => ':nonMasking', 'unit' => 'per SMS', 'description' => 'Sent from a regular number. The lowest cost option.'],
            ['name' => 'Masking SMS', 'price' => ':masking', 'unit' => 'per SMS', 'description' => 'Sent with the Docora name as the sender.'],
        ],
        'parts' => 'A long message or a message written in Bangla can count as more than one SMS. You see the count before a message is sent.',
        'whenTitle' => 'When an SMS is sent to a patient',
        'when' => [
            ['title' => 'Booking request received', 'description' => 'When a patient asks for an appointment and it is waiting for confirmation.'],
            ['title' => 'Appointment confirmed', 'description' => 'When the booking is confirmed, with the serial number, date and chamber.'],
            ['title' => 'Appointment rescheduled', 'description' => 'When the date or chamber of a booking changes.'],
            ['title' => 'Appointment cancelled', 'description' => 'When a booking is cancelled by the chamber.'],
            ['title' => 'Follow-up reminder', 'description' => 'A few days before the follow-up date written in the prescription.'],
            ['title' => 'Messages you send', 'description' => 'Any SMS you choose to send to your own patients.'],
        ],
        'control' => 'You can turn each automatic SMS on or off from your notification settings.',
        'free' => 'Account verification codes are never charged to you.',
    ],
    'extras' => [
        'eyebrow' => 'Also included',
        'title' => 'More for your practice at no extra cost',
        'items' => [
            ['icon' => 'mail', 'title' => 'Email is free', 'description' => 'Booking confirmations, changes and follow-up reminders go to patients by email with no charge, however many you send.'],
            ['icon' => 'monitor', 'title' => 'Desktop prescription app', 'description' => 'Write prescriptions in a desktop app built for the chamber, with the same patients and templates as the web.'],
            ['icon' => 'wifi-off', 'title' => 'Works offline', 'description' => 'Keep writing and printing when the internet is down. Your work syncs once you are back online.'],
        ],
    ],
    'faq' => [
        'eyebrow' => 'Questions',
        'title' => 'Before you join',
        'items' => [
            ['question' => 'What do I get with the profile fee?', 'answer' => 'For :profile paid once, you get a verified public profile with your chambers, visiting hours and fees. It stays listed for life and does not include appointments or prescriptions.'],
            ['question' => 'Can I add appointments or prescriptions later?', 'answer' => 'Yes. You can start with the profile and move to Appointments for :appointments a month or Appointments and prescriptions for :full a month at any time.'],
            ['question' => 'Is SMS included in the monthly plans?', 'answer' => 'No. SMS is pay as you go at :nonMasking per non-masking SMS and :masking per masking SMS. Email notices are free.'],
            ['question' => 'Can I write prescriptions without internet?', 'answer' => 'Yes. The desktop app in the Appointments and prescriptions plan works offline and syncs when the connection returns.'],
            ['question' => 'Who can see my profile?', 'answer' => 'Your profile becomes public only after our team reviews and approves your details.'],
        ],
    ],
    'cta' => [
        'title' => 'Ready to join?',
        'titleAccent' => 'Create your account in a few minutes.',
        'register' => 'Join as a doctor',
        'login' => 'Doctor login',
    ],
];
