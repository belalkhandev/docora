<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Services;

use Illuminate\Support\Facades\DB;

final class BootstrapService
{
    public const array DATASETS = ['drugs', 'drug_generics', 'rx_terms'];

    public function page(string $dataset, int $after, int $limit): array
    {
        $rows = DB::table($dataset)->where('id', '>', $after)->orderBy('id')->limit($limit)->get();

        return [
            'rows' => $rows->all(),
            'next_after' => $rows->count() === $limit ? (int) $rows->last()->id : null,
        ];
    }
}
