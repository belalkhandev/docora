<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Enums;

/**
 * Sections of an organization's public page, in their default order. The hero is always shown.
 */
enum PageSection: string
{
    case About = 'about';
    case Services = 'services';
    case Tests = 'tests';
    case Doctors = 'doctors';
    case Locations = 'locations';
    case Gallery = 'gallery';
    case Faqs = 'faqs';
    case Contact = 'contact';

    /**
     * Pharma pages never list services or tests: advertising prescription medicines to the public is restricted
     * in Bangladesh, so a pharma page is a company profile only. Tests are for diagnostic centres.
     */
    public function allowedFor(OrganizationType $type): bool
    {
        return match ($this) {
            self::Services => $type !== OrganizationType::Pharma,
            self::Tests => $type === OrganizationType::Diagnostic,
            default => true,
        };
    }

    /** @return list<string> */
    public static function defaultsFor(OrganizationType $type): array
    {
        return array_values(array_map(
            fn (self $section): string => $section->value,
            array_filter(self::cases(), fn (self $section): bool => $section->allowedFor($type)),
        ));
    }
}
