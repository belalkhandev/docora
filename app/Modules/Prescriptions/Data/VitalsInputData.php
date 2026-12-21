<?php

namespace App\Modules\Prescriptions\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class VitalsInputData extends Data
{
    public function __construct(
        public ?string $bp = null,
        public ?string $pulse = null,
        public ?string $temperature = null,
        public ?string $spo2 = null,
        public ?string $rr = null,
        public ?string $weight = null,
        public ?string $height = null,
        public ?string $rbs = null,
        public string $temperature_unit = 'f',
        public string $weight_unit = 'kg',
        public string $height_unit = 'cm',
    ) {}

    public static function rules(ValidationContext $context): array
    {
        $celsius = ($context->payload['temperature_unit'] ?? 'f') === 'c';
        $inches = ($context->payload['height_unit'] ?? 'cm') === 'in';

        return [
            'bp' => ['nullable', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'pulse' => ['nullable', 'integer', 'between:20,350'],
            'temperature' => ['nullable', 'numeric', $celsius ? 'between:25,45' : 'between:77,113'],
            'spo2' => ['nullable', 'integer', 'between:30,100'],
            'rr' => ['nullable', 'integer', 'between:4,120'],
            'weight' => ['nullable', 'numeric', 'between:0.2,700'],
            'height' => ['nullable', 'numeric', $inches ? 'between:12,107' : 'between:30,272'],
            'rbs' => ['nullable', 'numeric', 'between:0.5,70'],
            'temperature_unit' => ['sometimes', 'in:c,f'],
            'weight_unit' => ['sometimes', 'in:kg,lb'],
            'height_unit' => ['sometimes', 'in:cm,in'],
        ];
    }

    public static function messages(): array
    {
        return ['bp.regex' => __('prescriptions::messages.vitals_bp')];
    }

    public static function attributes(): array
    {
        return ['pulse' => 'heart rate', 'spo2' => 'SpO₂', 'rr' => 'respiratory rate', 'rbs' => 'RBS'];
    }
}
