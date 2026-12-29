<?php

namespace App\Modules\Claims\Data;

use App\Modules\Claims\Enums\RequestKind;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class ReportData extends Data
{
    public function __construct(
        public string $kind,
        public string $name,
        public string $phone,
        public ?string $message = null,
    ) {}

    public static function rules(): array
    {
        return [
            'kind' => ['required', Rule::in([RequestKind::Correction->value, RequestKind::Removal->value])],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'message' => ['nullable', 'required_if:kind,'.RequestKind::Correction->value, 'string', 'max:1000'],
        ];
    }
}
