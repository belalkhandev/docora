<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Prescriptions\Models\Catalog\ExamFinding;

final class ExamFindingOptions
{
    public function for(int $doctorId): array
    {
        return ExamFinding::query()
            ->visibleTo($doctorId)
            ->orderBy('id')
            ->get(['kind', 'en', 'bn'])
            ->groupBy('kind')
            ->map(fn ($items): array => $items->map(fn (ExamFinding $finding): string => $finding->label())->unique()->values()->all())
            ->all();
    }
}
