<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Prescription;

final class CustomSuggestionService
{
    private const int WINDOW = 500;

    private const int LIMIT = 10;

    public function suggest(DoctorScope $scope, string $section, ?string $query): array
    {
        $needle = mb_strtolower(trim((string) $query));
        $groups = [];

        $contents = Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->where('status', '!=', RxStatus::Voided->value)
            ->orderByDesc('id')
            ->limit(self::WINDOW)
            ->get(['id', 'content'])
            ->map(fn (Prescription $prescription): mixed => $prescription->content['custom'][$section] ?? null);

        foreach ($contents as $recency => $items) {
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                $text = is_array($item) && is_string($item['text'] ?? null) ? trim($item['text']) : '';

                if ($text === '') {
                    continue;
                }

                $name = mb_strtolower($text);

                if (! isset($groups[$name])) {
                    $groups[$name] = [
                        'text' => $text,
                        'duration' => is_string($item['duration'] ?? null) ? $item['duration'] : '',
                        'note' => is_string($item['note'] ?? null) ? $item['note'] : '',
                        'uses' => 0,
                        'recency' => $recency,
                        'name' => $name,
                    ];
                }

                $groups[$name]['uses']++;
            }
        }

        $matches = array_filter($groups, fn (array $group): bool => $needle === '' || str_contains($group['name'], $needle));

        usort($matches, fn (array $a, array $b): int => $b['uses'] <=> $a['uses'] ?: $a['recency'] <=> $b['recency'] ?: strcmp($a['name'], $b['name']));

        return array_map(
            fn (array $group): array => ['text' => $group['text'], 'duration' => $group['duration'], 'note' => $group['note'], 'uses' => $group['uses']],
            array_slice($matches, 0, self::LIMIT),
        );
    }
}
