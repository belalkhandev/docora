<?php

declare(strict_types=1);

namespace App\Modules\Chambers\Data;

use Spatie\LaravelData\Data;

final class ChamberInputData extends Data
{
    public const array SLOT_MINUTES = [10, 15, 20, 30];

    public function __construct(
        public string $name,
        public string $area,
        public string $address,
        public int $fee,
        public int $slot_minutes,
        public int $daily_limit,
        public int $advance_days,
        public bool $auto_confirm,
        public array $schedule,
        public ?string $city = null,
        public ?string $hospital = null,
        public ?string $phone = null,
        public ?bool $is_active = null,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'area' => ['required', 'string', 'exists:areas,slug'],
            'city' => ['nullable', 'string', 'exists:cities,slug'],
            'hospital' => ['nullable', 'string', 'exists:hospitals,slug'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'is_active' => ['nullable', 'boolean'],
            'fee' => ['required', 'integer', 'between:0,100000'],
            'slot_minutes' => ['required', 'in:'.implode(',', self::SLOT_MINUTES)],
            'daily_limit' => ['required', 'integer', 'between:0,500'],
            'advance_days' => ['required', 'integer', 'between:0,10'],
            'auto_confirm' => ['required', 'boolean'],
            'schedule' => ['required', 'array', 'size:7'],
            'schedule.*.day' => ['required', 'in:saturday,sunday,monday,tuesday,wednesday,thursday,friday', 'distinct'],
            'schedule.*.is_open' => ['required', 'boolean'],
            'schedule.*.opens_at' => ['required', 'date_format:H:i'],
            'schedule.*.closes_at' => ['required', 'date_format:H:i', 'after:schedule.*.opens_at'],
        ];
    }
}
