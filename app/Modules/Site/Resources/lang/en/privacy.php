<?php

return [
    'title' => 'Privacy policy',
    'description' => 'What information Docora collects, why we need it, who can see it and what you can ask us to do with it.',
    'updated' => 'Last updated: 28 December 2026',
    'sections' => [
        [
            'title' => 'Information we collect',
            'list' => [
                'When you book an appointment: the patient\'s name, phone number, gender and, if you give them, email, date of birth, weight, height, blood group and reason for the visit.',
                'When a doctor treats you through Docora: the prescriptions, measurements, allergies, conditions and notes the doctor or their team records.',
                'When you open a doctor or organization account: your name, email, phone number, password (stored in scrambled form), professional details, BMDC registration, photo and chambers.',
                'When you pay Docora: the plan, amount, payment method and transaction ID, and any receipt or bank details you send with a manual payment.',
                'When you use the site: technical details such as your IP address and browser, used to keep you signed in and to stop misuse. Your approximate location is used only if you ask us to find doctors near you.',
            ],
        ],
        [
            'title' => 'How we use it',
            'list' => [
                'To book and manage appointments and send confirmations, reminders and login codes by SMS or email.',
                'To let doctors and their teams care for their patients and write prescriptions.',
                'To check doctors before their profile is published.',
                'To take payments, keep invoices and answer support requests.',
                'To protect accounts and prevent fraud and spam.',
            ],
            'text' => ['We do not sell your personal information, and we do not use health information for advertising.'],
        ],
        [
            'title' => 'Who can see it',
            'list' => [
                'The doctor you book with, the assistants that doctor has allowed, and the organization that manages the chamber.',
                'The public can see doctor and organization profiles, and reviews that are published. Appointments and prescriptions are not public.',
                'Companies that help us run the service, such as hosting, SMS, email and maps providers, only as far as they need to do their work.',
                'Authorities, when the law requires it.',
            ],
        ],
        [
            'title' => 'Online payments',
            'text' => ['Online payments are handled by EPS (Easy Payment System). You enter your card, mobile banking or bank details on the EPS page, and Docora never sees or stores your card number or PIN. We send EPS your name, phone number, email, address and the amount so it can process the payment, and it tells us whether the payment succeeded.'],
        ],
        [
            'title' => 'AI health assistant',
            'text' => ['What you type or say to the AI assistant is sent to an outside AI provider, such as Google or Anthropic, to prepare the answer. Please do not include names, phone numbers or other details that identify you. The assistant does not replace a doctor.'],
        ],
        [
            'title' => 'Cookies',
            'text' => ['We use cookies that the site needs: to keep you signed in, protect forms, remember your language and, if you ask for it, remember the area near you. We do not use advertising cookies.'],
        ],
        [
            'title' => 'How long we keep it and how we protect it',
            'text' => [
                'We keep account, appointment and medical records while they are needed for your care, for the doctor\'s record keeping or by law. Payment records are kept for accounting.',
                'Access is limited by role, and passwords are never stored as plain text. No system is completely secure, so please keep your password and login codes private.',
            ],
        ],
        [
            'title' => 'The Docora mobile app',
            'text' => ['The app shows and saves the same information as the website. The points below are only about the app.'],
            'list' => [
                'Patients sign in with their mobile number and a code sent by SMS. Everyone who uses the same number sees the same family records.',
                'So that the app works without internet, it keeps an encrypted copy on the phone: a doctor\'s recent patients, visits and prescriptions, or the pages a patient or organization has opened. Signing out removes it.',
                'If the phone has a fingerprint, face or screen lock, doctors and staff use it to open the app again. That check stays on the phone. We never receive it.',
                'The app opens only the photos and files you choose, for example a lab report or a signature. It does not read your location, contacts, messages or call history.',
                'Notifications travel through Google (Firebase). Google gets an address of the phone and what kind of news it is, for example a new or confirmed appointment, never a name, a date or medical details. You can turn notifications off in the phone\'s settings.',
                'The app has no advertising and no tracking by other companies.',
            ],
        ],
        [
            'title' => 'Your choices',
            'list' => [
                'Ask for a copy of your information, or ask us to correct it.',
                'Ask us to close your account or delete your information. Some medical and payment records may have to be kept, and we will tell you if so.',
                'For a mistake in a prescription or medical record, please ask the doctor who wrote it.',
            ],
        ],
        [
            'id' => 'delete',
            'title' => 'How to delete your information',
            'list' => [
                'Patients can delete their account in the Docora app: open Account and tap Delete account. This signs the number out everywhere, cancels the coming visits and stops showing the old records. The doctors and organizations keep the records they made. To ask about those, contact us.',
                'Write to us or call, using the contact details at the end of this page. Say whether you want your whole account deleted or only some information.',
                'Doctors and organizations write from the email of the account. Patients call from, or write down, the mobile number their records are kept under. We check that it is you.',
                'We answer within 30 days. We delete the account, the sign-ins and the contact details. Prescriptions, medical records and payment records are kept when the doctor or the law needs them, and we tell you which.',
            ],
        ],
        [
            'title' => 'Children',
            'text' => ['A parent or guardian should book for a child and give the child\'s information.'],
        ],
        [
            'title' => 'Changes to this policy',
            'text' => ['If we change this policy we will update this page and the date at the top.'],
        ],
    ],
    'contactTitle' => 'Questions about your privacy',
    'contactText' => 'Write to us or call. We may ask you to confirm who you are before we share or change anything.',
];
