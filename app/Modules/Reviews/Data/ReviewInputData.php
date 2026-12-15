<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Data;

use Spatie\LaravelData\Data;

final class ReviewInputData extends Data
{
    public function __construct(
        public string $patient_name,
        public string $phone,
        public int $rating,
        public ?string $comment = null,
        public ?string $code = null,
    ) {}

    public static function rules(): array
    {
        return [
            'patient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'code' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function normalizedPhone(): string
    {
        $digits = preg_replace('/\D/', '', $this->phone) ?? '';

        return str_starts_with($digits, '880') && strlen($digits) === 13 ? '0'.substr($digits, 3) : $digits;
    }
}
