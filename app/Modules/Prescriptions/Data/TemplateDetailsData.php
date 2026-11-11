<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use Spatie\LaravelData\Data;

final class TemplateDetailsData extends Data
{
    public function __construct(
        public string $name,
        public ?string $group = null,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'group' => ['nullable', 'string', 'max:60'],
        ];
    }
}
