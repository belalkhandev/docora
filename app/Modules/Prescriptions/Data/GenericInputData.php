<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Models\DrugGeneric;
use Spatie\LaravelData\Data;

final class GenericInputData extends Data
{
    /**
     * @param  list<string>  $classes
     * @param  array<string, string|null>  $sections
     */
    public function __construct(
        public string $name,
        public array $classes = [],
        public array $sections = [],
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'classes' => ['present', 'array', 'max:20'],
            'classes.*' => ['string', 'max:150'],
            'sections' => ['present', 'array:'.implode(',', DrugGeneric::SECTIONS)],
            'sections.*' => ['nullable', 'string', 'max:30000'],
        ];
    }
}
