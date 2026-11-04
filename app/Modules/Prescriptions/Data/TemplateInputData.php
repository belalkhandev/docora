<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Support\RxRules;
use Spatie\LaravelData\Data;

final class TemplateInputData extends Data
{
    public function __construct(
        public string $name,
        public array $content,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            ...RxRules::content(),
        ];
    }
}
