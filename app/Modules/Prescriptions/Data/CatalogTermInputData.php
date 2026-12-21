<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use Spatie\LaravelData\Data;

final class CatalogTermInputData extends Data
{
    public function __construct(
        public ?string $en = null,
        public ?string $bn = null,
    ) {}

    public static function rules(): array
    {
        return [
            'en' => ['nullable', 'required_without:bn', 'string', 'max:300'],
            'bn' => ['nullable', 'string', 'max:300'],
        ];
    }

    public static function messages(): array
    {
        return ['en.required_without' => __('prescriptions::catalog.name_required')];
    }
}
