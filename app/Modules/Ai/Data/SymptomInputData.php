<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

use Spatie\LaravelData\Data;

final class SymptomInputData extends Data
{
    public function __construct(
        public string $symptoms,
        public ?string $near = null,
    ) {}

    public static function rules(): array
    {
        return [
            'symptoms' => ['required', 'string', 'min:10', 'max:1000'],
            'near' => ['nullable', 'regex:/^-?\d{1,2}(\.\d+)?,-?\d{1,3}(\.\d+)?$/'],
        ];
    }
}
