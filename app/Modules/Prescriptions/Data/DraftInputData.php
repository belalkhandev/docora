<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Support\RxRules;
use Spatie\LaravelData\Data;

final class DraftInputData extends Data
{
    public function __construct(
        public array $content,
        public string $date,
        public int $lock_version,
        public ?int $chamber_id = null,
    ) {}

    public static function rules(): array
    {
        return [
            ...RxRules::content(),
            'date' => ['required', 'date_format:Y-m-d'],
            'lock_version' => ['required', 'integer', 'min:1'],
            'chamber_id' => ['nullable', 'integer', 'exists:chambers,id'],
        ];
    }
}
