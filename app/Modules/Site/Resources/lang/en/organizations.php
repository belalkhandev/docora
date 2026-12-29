<?php

return [
    'seo' => [
        'title' => 'For hospitals, clinics and diagnostic centres',
        'description' => 'How organizations use Docora: appointments for every doctor, a live queue, patient bills, lab reports and staff logins, and what it costs per doctor.',
    ],
    'nav' => 'For organizations',
    'hero' => [
        'title' => 'Run your whole organization on one platform',
        'description' => 'Appointments for every doctor, a live queue, patient bills and lab reports, with a separate login for each of your staff.',
        'cta' => 'Create your account',
        'secondary' => 'See plans and pricing',
        'screen' => [
            'title' => 'Waiting room screen',
            'now' => 'Now inside',
            'rows' => [
                ['name' => 'Doctor 1', 'room' => 'Medicine', 'serial' => '12'],
                ['name' => 'Doctor 2', 'room' => 'Cardiology', 'serial' => '7'],
                ['name' => 'Doctor 3', 'room' => 'Child care', 'serial' => '21'],
            ],
        ],
    ],
    'pillars' => [
        ['icon' => 'calendar-days', 'title' => 'Appointments', 'text' => 'Serials for every doctor in one place'],
        ['icon' => 'receipt', 'title' => 'Patient bills', 'text' => 'Payments, dues and the day closing'],
        ['icon' => 'flask-conical', 'title' => 'Lab reports', 'text' => 'From sample to report, with your prices'],
        ['icon' => 'users-round', 'title' => 'Doctors and staff', 'text' => 'A login with the right access for each'],
    ],
    'types' => [
        'eyebrow' => 'Who it is for',
        'title' => 'Choose your kind of organization',
        'description' => 'You see only the tools your organization needs.',
        'items' => [
            'hospital' => 'All your doctors, appointments, bills and lab in one panel.',
            'clinic' => 'Serials, bills and tests, handled from one desk.',
            'consultation' => 'Many doctors and chambers, one front desk.',
            'diagnostic' => 'Test prices, samples and reports, and the doctors who sit with you.',
            'pharmacy' => 'Serials and bills for the doctors who see patients at your pharmacy.',
            'pharma' => 'A company page, and your medicines for doctors who allow them.',
            'other' => 'Any other healthcare organization that works with doctors and patients.',
        ],
    ],
    'desk' => [
        'eyebrow' => 'Front desk',
        'title' => 'One desk for all your doctors',
        'description' => 'Patients book online or call you. Your front desk sees every doctor’s list for the day and calls the next patient.',
        'features' => [
            'Take and edit appointments for every doctor',
            'A live queue, with a waiting room screen for your TV',
            'Appointment SMS to patients in your own words',
            'Appointments, the queue and bills keep working without internet',
        ],
        'panel' => [
            'title' => 'Today’s appointments',
            'chamber' => 'All doctors',
            'rows' => [
                ['name' => 'Patient 1', 'time' => 'Doctor 1 · 5:00 PM', 'status' => 'Confirmed', 'tone' => 'confirmed'],
                ['name' => 'Patient 2', 'time' => 'Doctor 2 · 5:10 PM', 'status' => 'Confirmed', 'tone' => 'confirmed'],
                ['name' => 'Patient 3', 'time' => 'Doctor 1 · 5:15 PM', 'status' => 'Waiting', 'tone' => 'waiting'],
                ['name' => 'Patient 4', 'time' => 'Doctor 3 · 5:20 PM', 'status' => 'Confirmed', 'tone' => 'confirmed'],
            ],
        ],
    ],
    'bills' => [
        'eyebrow' => 'Bills and lab',
        'title' => 'From the bill to the report, without a second register',
        'description' => 'Make one bill for the visit and the tests. Each test goes to your lab, and the report goes to the patient and the doctor who ordered it.',
        'features' => [
            'Cash, bKash, Nagad and card payments, dues and refunds',
            'Discounts and refunds only by the staff you choose',
            'Day closing for each staff member',
            'Your own test list and prices',
            'Patients see their reports in their own Docora account',
        ],
        'panel' => [
            'title' => 'Patient bill',
            'tag' => 'Example',
            'rows' => [
                ['name' => 'Doctor’s visit', 'amount' => '৳800'],
                ['name' => 'Blood test (CBC)', 'amount' => '৳400'],
                ['name' => 'Discount', 'amount' => '− ৳100'],
            ],
            'paid' => ['name' => 'Paid by bKash', 'amount' => '৳1,100'],
            'status' => 'Report ready',
        ],
    ],
    'team' => [
        'eyebrow' => 'Doctors and staff',
        'title' => 'Everyone gets the access they need, and no more',
        'description' => 'Invite doctors by BMDC number or mobile number. Give each staff member a role, or pick what they can do one by one.',
        'features' => [
            'Your own page on Docora with your doctors, services and locations',
            'Your letterhead on prescriptions, if the doctor allows it',
            'Reports for each doctor, as counts only',
        ],
        'panel' => [
            'title' => 'Staff roles',
            'rows' => [
                ['icon' => 'user-round', 'name' => 'Owner and admin', 'text' => 'Everything'],
                ['icon' => 'users-round', 'name' => 'Manager', 'text' => 'Doctors, appointments, bills, lab, SMS and your page'],
                ['icon' => 'calendar-days', 'name' => 'Front desk', 'text' => 'Appointments, the queue, bills and lab'],
                ['icon' => 'flask-conical', 'name' => 'Lab staff', 'text' => 'Samples and reports'],
            ],
        ],
    ],
    'steps' => [
        'eyebrow' => 'How to join',
        'title' => 'Five steps from sign up to your first patient',
        'items' => [
            ['title' => 'Create your account', 'description' => 'Give your organization’s name, type, address and trade licence number, and choose your login.'],
            ['title' => 'Verify your contact', 'description' => 'Enter the codes we send to your phone and email.'],
            ['title' => 'Get approved', 'description' => 'Our team checks your documents. You can add doctors once your organization is approved.'],
            ['title' => 'Add doctors and staff', 'description' => 'Invite your doctors, set their chambers and give each staff member a login.'],
            ['title' => 'Choose your seats', 'description' => 'Buy seats for the doctors who need them, and publish your page.'],
        ],
    ],
    'plans' => [
        'eyebrow' => 'Plans and pricing',
        'title' => 'Pay only for the doctors who need it',
        'description' => 'A seat opens the paid tools for one doctor. The more seats you buy, the less each one costs. All prices are in Bangladeshi taka.',
        'period' => '/doctor each month',
        'tier' => ':price each from :count doctors',
        'items' => [
            'seat_appointments' => [
                'tag' => 'Appointments seat',
                'name' => 'Appointments',
                'description' => 'Online booking and the front desk for one doctor.',
                'cta' => 'Start with appointments',
                'features' => [
                    'Online booking and serial numbers',
                    'Your front desk runs the doctor’s list',
                    'Live queue and waiting room screen',
                    'Appointment SMS from your SMS balance',
                ],
            ],
            'seat_prescriptions' => [
                'tag' => 'Prescriptions seat',
                'name' => 'Prescriptions and appointments',
                'description' => 'Prescription writing for one doctor, with appointments included.',
                'cta' => 'Get started',
                'features' => [
                    'Everything in the Appointments seat, included',
                    'Prescription writing with medicine search',
                    'Templates and your own letterhead',
                    'Desktop app that works offline',
                ],
            ],
        ],
    ],
    'faq' => [
        'eyebrow' => 'Questions',
        'title' => 'Before you join',
        'items' => [
            ['question' => 'What do we pay for?', 'answer' => 'Seats for your doctors, from :appointments a month each, and the SMS you send. Patient bills, the lab, staff logins and your page do not need a seat.'],
            ['question' => 'Does a doctor who already has a plan need a seat?', 'answer' => 'No. A doctor who already pays for appointments or prescriptions can work with you on their own plan.'],
            ['question' => 'Can we see a doctor’s prescriptions?', 'answer' => 'No. You see how many were written, never what is in them. You also never see patients from the doctor’s other chambers.'],
            ['question' => 'Does our patients’ money go through Docora?', 'answer' => 'No. Patients pay you directly by cash, bKash, Nagad or card. Docora only keeps the record.'],
            ['question' => 'What do we need to apply?', 'answer' => 'Your trade licence number. Pharmacies and medicine companies also need their DGDA licence number.'],
        ],
    ],
    'cta' => [
        'title' => 'Bring your organization to Docora.',
        'titleAccent' => 'Create your account in a few minutes.',
        'register' => 'Join as an organization',
        'login' => 'Organization login',
    ],
];
