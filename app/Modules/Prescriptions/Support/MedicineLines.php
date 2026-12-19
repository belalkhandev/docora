<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

final class MedicineLines
{
    /**
     * @return list<array{name: string, generic: string, schedule: string}>
     */
    public static function from(array $medicines): array
    {
        return array_map(fn (array $medicine): array => [
            'name' => (string) ($medicine['name'] ?? ''),
            'generic' => (string) ($medicine['generic'] ?? ''),
            'schedule' => implode('; ', array_filter(array_map(
                fn (array $step): string => implode(' · ', array_filter([
                    trim((string) ($step['frequency'] ?? '')),
                    trim((string) ($step['instruction'] ?? '')),
                    trim((string) ($step['duration'] ?? '')),
                ])),
                array_values($medicine['steps'] ?? []),
            ))),
        ], array_values($medicines));
    }
}
