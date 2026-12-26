<?php

namespace App\Modules\Organizations\Enums;

enum OrganizationType: string
{
    case Hospital = 'hospital';
    case Clinic = 'clinic';
    case Diagnostic = 'diagnostic';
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
            self::Diagnostic => 'Diagnostic centre',
            self::Pharma => 'Pharmaceutical company',
            self::Other => 'Other',
        };
    }

    /** Feature switches per type, so panels and policies never test the type directly. */
    public function can(OrgCapability $capability): bool
    {
        return match ($capability) {
            OrgCapability::Medicines => in_array($this, [self::Hospital, self::Clinic, self::Pharma], true),
            OrgCapability::Investigations => $this === self::Diagnostic,
            OrgCapability::Letterhead, OrgCapability::HospitalLink, OrgCapability::Chambers => in_array($this, [self::Hospital, self::Clinic, self::Diagnostic], true),
            OrgCapability::LandingPage => true,
            OrgCapability::Seats, OrgCapability::CatalogPriority, OrgCapability::Terms, OrgCapability::Appointments, OrgCapability::PatientBills, OrgCapability::Lab, OrgCapability::Sms => $this !== self::Pharma,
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
