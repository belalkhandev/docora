<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Schemas;

use App\Modules\Doctors\Data\DoctorDetailData;

final class FaqSchema
{
    public static function make(DoctorDetailData $doctor): ?array
    {
        if ($doctor->faqs === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ], $doctor->faqs),
        ];
    }
}
