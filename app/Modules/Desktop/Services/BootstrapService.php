<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Services;

use Illuminate\Support\Facades\DB;

final class BootstrapService
{
    public const array DATASETS = ['drugs', 'drug_generics', 'complaints', 'diagnoses', 'investigations', 'advices', 'examinations', 'frequencies', 'instructions'];

    private const array OWNED = ['drugs', 'complaints', 'diagnoses', 'investigations', 'advices', 'examinations', 'frequencies', 'instructions'];

    public function page(string $dataset, int $after, int $limit, int $doctorId): array
    {
        $rows = DB::table($dataset)
            ->when(in_array($dataset, self::OWNED, true), fn ($query) => $query->where(fn ($inner) => $inner->whereNull('doctor_id')->orWhere('doctor_id', $doctorId)))
            ->where('id', '>', $after)->orderBy('id')->limit($limit)->get();

        return [
            'rows' => $rows->all(),
            'next_after' => $rows->count() === $limit ? (int) $rows->last()->id : null,
        ];
    }
}
