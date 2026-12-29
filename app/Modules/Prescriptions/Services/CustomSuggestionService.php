<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionCustomItem;
use App\Support\RankedSearch;

final class CustomSuggestionService
{
    private const int WINDOW = 500;

    private const int LIMIT = 10;

    public function suggest(DoctorScope $scope, string $section, ?string $query): array
    {
        $needle = mb_strtolower(trim((string) $query));
        $groups = [];

        $ids = Prescription::query()
            ->where('doctor_id', $scope->doctorId)
            ->where('status', '!=', RxStatus::Voided->value)
            ->orderByDesc('id')
            ->limit(self::WINDOW)
            ->pluck('id')
            ->flip();

        $items = PrescriptionCustomItem::query()
            ->whereIn('prescription_id', $ids->keys())
            ->where('section', $section)
            ->orderByDesc('prescription_id')
            ->orderBy('position')
            ->get(['prescription_id', 'text', 'duration', 'note']);

        foreach ($items as $item) {
            $text = trim($item->text);
            $name = mb_strtolower($text);

            $groups[$name] ??= [
                'text' => $text,
                'duration' => (string) $item->duration,
                'note' => (string) $item->note,
                'uses' => 0,
                'recency' => $ids[$item->prescription_id],
                'name' => $name,
            ];

            $groups[$name]['uses']++;
        }

        $matches = array_filter($groups, fn (array $group): bool => $needle === '' || str_contains($group['name'], $needle));

        usort($matches, fn (array $a, array $b): int => RankedSearch::rank($needle, [$a['name']]) <=> RankedSearch::rank($needle, [$b['name']]) ?: $b['uses'] <=> $a['uses'] ?: $a['recency'] <=> $b['recency'] ?: strcmp($a['name'], $b['name']));

        return array_map(
            fn (array $group): array => ['text' => $group['text'], 'duration' => $group['duration'], 'note' => $group['note'], 'uses' => $group['uses']],
            array_slice($matches, 0, self::LIMIT),
        );
    }
}
