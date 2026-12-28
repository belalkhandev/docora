<?php

namespace App\Modules\Assistants\Data;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class AssistantInputData extends Data
{
    public function __construct(
        public string $name,
        public string $email,
        public string $phone,
        public array $chamber_ids,
        public ?string $password = null,
        public ?array $permissions = null,
    ) {}

    /** The phone is how they set their password, so it is kept in the one form SMS can reach. */
    public static function prepareForPipeline(array $properties): array
    {
        if (is_string($properties['phone'] ?? null)) {
            $properties['phone'] = SmsNumbers::normalize($properties['phone']) ?? $properties['phone'];
        }

        return $properties;
    }

    public static function rules(): array
    {
        $ignore = request()->route('id');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.(self::userIdFor($ignore) ?? 'NULL')],
            'phone' => ['required', 'regex:/^\+?[0-9\s\-]{10,18}$/', 'unique:users,phone,'.(self::userIdFor($ignore) ?? 'NULL')],
            'chamber_ids' => ['required', 'array', 'min:1'],
            'chamber_ids.*' => ['integer'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(AssistantPermission::values())],
        ];
    }

    private static function userIdFor(mixed $assistantId): ?int
    {
        if ($assistantId === null) {
            return null;
        }

        return Assistant::query()->whereKey($assistantId)->value('user_id');
    }
}
