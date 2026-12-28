<?php

namespace App\Modules\Organizations\Schemas;

use App\Modules\Doctors\Data\DoctorSummaryData;
use App\Modules\Doctors\Schemas\PhysicianSchema;

final class OrganizationSchema
{
    private const array TYPES = [
        'hospital' => 'Hospital',
        'clinic' => 'MedicalClinic',
        'consultation' => 'MedicalClinic',
        'diagnostic' => 'DiagnosticLab',
        'pharmacy' => 'Pharmacy',
        'pharma' => 'Organization',
        'other' => 'MedicalOrganization',
    ];

    /** @param array<string, mixed> $view from OrgPublicPages::view() */
    public static function make(array $view): array
    {
        $organization = $view['organization'];
        $page = $view['page'];
        $location = $page['locations'][0] ?? null;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => self::TYPES[$organization['type']] ?? 'MedicalOrganization',
            'name' => $organization['name'],
            'url' => $view['url'],
            'description' => $page['about'] ?: $page['tagline'],
            'logo' => $organization['logo'],
            'image' => $page['cover'],
            'telephone' => $organization['phone'],
            'email' => $organization['email'],
            'foundingDate' => $page['established'] ? (string) $page['established'] : null,
            'numberOfBeds' => $organization['type'] === 'hospital' ? $page['beds'] : null,
            'sameAs' => array_values(array_filter($page['social'] ?? [])) ?: null,
            'address' => $location ? array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $location['address'] ?? null,
                'addressLocality' => ($location['area'] ?? '') ?: null,
                'addressCountry' => 'BD',
            ]) : null,
            'member' => array_map(fn (DoctorSummaryData $doctor): array => array_filter([
                '@type' => 'Physician',
                'name' => $doctor->name,
                'url' => $doctor->url,
                'medicalSpecialty' => PhysicianSchema::specialty($doctor->specialties),
            ], fn (mixed $value): bool => $value !== null), $view['doctors']) ?: null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /** @param list<array{question: string, answer: string}> $faqs */
    public static function faq(array $faqs): ?array
    {
        if ($faqs === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ], $faqs),
        ];
    }
}
