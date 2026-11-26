<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Data;

use Spatie\LaravelData\Data;

final class MedicineInputData extends Data
{
    public function __construct(
        public string $brand,
        public string $generic,
        public string $form,
        public ?string $strength = null,
        public ?string $pack = null,
        public ?string $price = null,
        public ?string $company = null,
    ) {}

    public static function rules(): array
    {
        return [
            'brand' => ['required', 'string', 'max:150'],
            'generic' => ['required', 'string', 'max:255', 'exists:drug_generics,name'],
            'form' => ['required', 'string', 'max:80'],
            'strength' => ['nullable', 'string', 'max:80'],
            'pack' => ['nullable', 'string', 'max:40'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'company' => ['nullable', 'string', 'max:120'],
        ];
    }

    public static function messages(): array
    {
        return ['generic.exists' => 'Pick a generic from the list, so interaction and allergy checks keep working.'];
    }
}
