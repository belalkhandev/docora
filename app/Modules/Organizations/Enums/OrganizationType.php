<?php

namespace App\Modules\Organizations\Enums;

enum OrganizationType: string
{
    case Hospital = 'hospital';
    case Clinic = 'clinic';
    case Consultation = 'consultation';
    case Diagnostic = 'diagnostic';
    case Pharmacy = 'pharmacy';
    case Pharma = 'pharma';
    case Other = 'other';

    /** The type name in the visitor's language, for public pages. */
    public function localizedLabel(): string
    {
        return __("organizations::messages.types.{$this->value}");
    }

    public function label(): string
    {
        return match ($this) {
            self::Hospital => 'Hospital',
            self::Clinic => 'Clinic',
            self::Consultation => 'Consultation centre',
            self::Diagnostic => 'Diagnostic centre',
            self::Pharmacy => 'Pharmacy',
            self::Pharma => 'Pharmaceutical company',
            self::Other => 'Other',
        };
    }

    /** Sells or makes medicines, so it needs a licence of the drug administration (DGDA). */
    public function needsDrugLicense(): bool
    {
        return $this === self::Pharma || $this === self::Pharmacy;
    }

    /**
     * Feature switches per type, so panels and policies never test the type directly. A pharmacy can have doctors who
     * see patients there, but it has no say in what they prescribe: no medicines, no priority and no paid seats.
     */
    public function can(OrgCapability $capability): bool
    {
        return match ($capability) {
            OrgCapability::Medicines => in_array($this, [self::Hospital, self::Clinic, self::Consultation, self::Pharma], true),
            OrgCapability::Investigations, OrgCapability::Pathology => $this === self::Diagnostic,
            OrgCapability::Letterhead, OrgCapability::HospitalLink => in_array($this, [self::Hospital, self::Clinic, self::Consultation, self::Diagnostic], true),
            OrgCapability::Chambers => in_array($this, [self::Hospital, self::Clinic, self::Consultation, self::Diagnostic, self::Pharmacy], true),
            OrgCapability::LandingPage => true,
            OrgCapability::Appointments, OrgCapability::PatientBills, OrgCapability::Sms => $this !== self::Pharma,
            OrgCapability::Seats, OrgCapability::CatalogPriority, OrgCapability::Terms, OrgCapability::Lab => ! $this->needsDrugLicense(),
        };
    }

    /** @return list<string> */
    public function capabilities(): array
    {
        return array_values(array_map(
            fn (OrgCapability $capability): string => $capability->value,
            array_filter(OrgCapability::cases(), $this->can(...)),
        ));
    }
}
