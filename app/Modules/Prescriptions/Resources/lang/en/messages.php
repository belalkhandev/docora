<?php

declare(strict_types=1);

return [
    'locked' => 'This prescription is locked and can no longer be edited.',
    'stale' => 'This prescription was updated in another tab or device. Choose which copy to keep.',
    'empty' => 'Write at least one item, such as a complaint, investigation, medicine or advice, before saving.',
    'empty_dose' => 'Write at least one part of the dose before saving it as default.',
    'only_saved_amend' => 'Only a saved prescription can be amended.',
    'only_saved_void' => 'Only a saved prescription can be voided.',
    'only_saved_follow_up' => 'A follow-up can only be written from a saved prescription.',
    'only_draft_submit' => 'Only a draft can be sent to the doctor for review.',
    'chamber_required' => 'Choose the chamber this prescription belongs to.',
    'locked_after_day' => 'This prescription was saved on an earlier day and can no longer be changed. Write a follow-up instead.',
    'allergy_alert' => 'Patient is allergic to :allergy. :drug may cause a reaction.',
    'layout_incomplete' => 'The layout must contain every standard section exactly once.',
    'custom_key' => 'Custom section keys must look like custom_ followed by 4 to 16 lowercase letters or digits.',
    'medicine_forbidden' => 'Only the medicine section has medicine options.',
    'custom_required' => 'Custom sections need their search, duration and note options.',
    'custom_forbidden' => 'Standard sections cannot have custom options.',
    'sms_ready' => 'Your prescription :number from :doctor is ready. View it at :url',
    'verify' => [
        'title' => 'Prescription check',
        'valid' => 'This prescription is genuine',
        'valid_hint' => 'It was written and saved on Docora by the doctor below. Match the ref, date and medicines with the paper.',
        'cancelled' => 'This prescription was cancelled',
        'cancelled_hint' => 'The doctor cancelled or replaced it. Do not use it to buy medicine. Ask the patient for the latest prescription.',
        'draft' => 'This prescription is not final yet',
        'draft_hint' => 'The doctor has not saved the final version. Do not use this paper to buy medicine. Ask for the final prescription.',
        'ref' => 'Prescription ref',
        'bmdc' => 'BMDC registration number',
        'number' => 'Prescription no',
        'date' => 'Date',
        'chamber' => 'Chamber',
        'medicines' => 'Medicines',
        'privacy' => 'To protect privacy, the patient and their illness are not shown here.',
    ],
];
